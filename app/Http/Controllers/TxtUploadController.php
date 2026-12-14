<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessCasemixImportJob;
use App\Models\CasemixImport;
use App\Models\FragmentationVisit;
use App\Models\ParserProfile;
use App\Services\Casemix\AuditTrailService;
use App\Services\Casemix\ClaimIngestionService;
use App\Services\Casemix\SmartTxtParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TxtUploadController extends Controller
{
    public function index(): View
    {
        $profiles = ParserProfile::where('is_active', true)->orderBy('name')->get();
        $connectivityStats = CasemixImport::activeModuleStats();
        $activeImports = $connectivityStats['imports'];
        $activeImport = $activeImports->last();

        return view('upload.index', compact('profiles', 'activeImport', 'activeImports', 'connectivityStats'));
    }

    public function store(
        Request $request,
        SmartTxtParserService $parser,
        ClaimIngestionService $ingestionService,
        AuditTrailService $audit
    ): RedirectResponse {
        $validated = $request->validate([
            'txt_file' => ['nullable', 'file', 'mimes:txt,csv,tsv', 'max:25600'],
            'txt_files' => ['nullable', 'array', 'max:20'],
            'txt_files.*' => ['file', 'mimes:txt,csv,tsv', 'max:25600'],
            'parser_profile_id' => ['nullable', 'exists:parser_profiles,id'],
            'process_mode' => ['nullable', 'in:sync,queue'],
            'redirect_to' => ['nullable', 'in:upload,fragmentation'],
        ]);

        $uploadedFiles = [];
        if ($request->hasFile('txt_files')) {
            $uploadedFiles = array_values(array_filter((array) $request->file('txt_files')));
        } elseif ($request->hasFile('txt_file')) {
            $uploadedFiles = [$request->file('txt_file')];
        }

        if (empty($uploadedFiles)) {
            return back()->withErrors(['txt_file' => 'Silakan pilih file TXT INA-CBG untuk diupload.']);
        }

        $preferredProfile = ! empty($validated['parser_profile_id'])
            ? ParserProfile::find($validated['parser_profile_id'])
            : null;
        $mode = $validated['process_mode'] ?? 'sync';
        $useDefaultHospital = $request->boolean('use_default_hospital');

        // Validasi semua file terlebih dahulu sebelum menggantikan dataset lama
        $validatedPayloads = [];
        $skippedErrors = [];
        $seenHashesInRequest = [];

        foreach ($uploadedFiles as $file) {
            $origName = $file->getClientOriginalName();
            $rawContent = file_get_contents($file->getRealPath());
            if ($rawContent === false || trim($rawContent) === '') {
                $skippedErrors[] = "{$origName}: File TXT kosong atau tidak dapat dibaca.";
                continue;
            }

            if (str_contains($rawContent, "\x00") && ! str_starts_with($rawContent, "\xFF\xFE") && ! str_starts_with($rawContent, "\xFE\xFF")) {
                $skippedErrors[] = "{$origName}: File ditolak karena terindikasi konten biner non-teks.";
                continue;
            }

            $fileHash = hash('sha256', $rawContent);
            if (isset($seenHashesInRequest[$fileHash])) {
                $skippedErrors[] = "File {$origName} duplikat dengan file lain dalam upload yang sama.";
                continue;
            }
            $seenHashesInRequest[$fileHash] = true;

            $inspection = $parser->inspect($rawContent, $preferredProfile);
            if (! ($inspection['valid'] ?? false)) {
                $skippedErrors[] = "{$origName}: ".($inspection['error'] ?? 'Struktur TXT tidak valid.');
                continue;
            }

            $validatedPayloads[] = [
                'file' => $file,
                'origName' => $origName,
                'rawContent' => $rawContent,
                'fileHash' => $fileHash,
                'inspection' => $inspection,
            ];
        }

        if (empty($validatedPayloads)) {
            return back()->withErrors(['txt_file' => implode(' | ', $skippedErrors) ?: 'File TXT tidak valid.']);
        }

        // Hapus & gantikan data TXT sebelumnya sehingga hanya satu dataset TXT aktif
        $ingestionService->clearAllExistingData();

        $createdImports = [];
        $mappingNeededImports = [];

        foreach ($validatedPayloads as $item) {
            $file = $item['file'];
            $origName = $item['origName'];
            $rawContent = $item['rawContent'];
            $fileHash = $item['fileHash'];
            $inspection = $item['inspection'];

            $storedName = 'casemix_uploads/'.now()->format('Ymd_His').'_'.Str::random(8).'.txt';
            Storage::disk('local')->put($storedName, $rawContent);

            $batchCode = 'TXT-'.now()->format('Ymd-His').'-'.strtoupper(Str::random(4));
            $matchedProfile = $inspection['matched_profile'];

            $import = CasemixImport::create([
                'user_id' => $request->user()->id,
                'parser_profile_id' => $matchedProfile?->id,
                'batch_code' => $batchCode,
                'original_filename' => $origName,
                'stored_path' => $storedName,
                'file_hash' => $fileHash,
                'file_size' => $file->getSize(),
                'detected_encoding' => $inspection['encoding'],
                'detected_delimiter' => $inspection['delimiter_label'],
                'detected_format' => $inspection['detected_format'],
                'detected_version' => $inspection['detected_version'],
                'record_structure' => $inspection['record_structure'],
                'header_columns' => $inspection['headers'],
                'preview_rows' => $inspection['preview_rows'],
                'mapping_override' => $useDefaultHospital ? ['_use_default_hospital' => true] : null,
                'status' => $inspection['mapping_required'] ? 'mapping_required' : 'pending',
                'progress_percent' => $inspection['mapping_required'] ? 10 : 5,
                'total_rows' => $inspection['total_data_rows'],
            ]);

            $audit->log(
                action: 'txt_uploaded',
                entityType: 'CasemixImport',
                entityId: $import->id,
                description: "Upload file TXT {$import->original_filename} menggantikan data sebelumnya (Encoding {$import->detected_encoding}, Delimiter {$import->detected_delimiter}).",
                newValues: ['filename' => $origName, 'mapping_required' => $inspection['mapping_required']],
                request: $request,
            );

            if ($inspection['mapping_required']) {
                $mappingNeededImports[] = $import;
                $createdImports[] = $import;
                continue;
            }

            if ($mode === 'queue') {
                ProcessCasemixImportJob::dispatch($import->id);
            } else {
                $ingestionService->processImport($import);
            }

            $createdImports[] = $import;
        }

        if (count($createdImports) === 1 && ($validated['redirect_to'] ?? 'upload') !== 'fragmentation') {
            $single = $createdImports[0];
            if (! empty($mappingNeededImports)) {
                return redirect()->route('upload.preview', $single)
                    ->with('warning', 'Format TXT belum sepenuhnya dikenali. Silakan petakan kolom secara manual sebelum parsing.');
            }

            if ($mode === 'queue') {
                return redirect()->route('upload.preview', $single)
                    ->with('success', "File {$single->original_filename} berhasil diupload menggantikan data lama. Proses berjalan di latar belakang.");
            }

            return redirect()->route('upload.preview', $single)
                ->with('success', "Upload dan analisis otomatis selesai untuk {$single->original_filename} (data TXT lama telah digantikan).");
        }

        $importIds = collect($createdImports)->pluck('id')->all();
        $fragRedCount = FragmentationVisit::whereIn('import_id', $importIds)->where('status_color', 'red')->count();
        $fragYellowCount = FragmentationVisit::whereIn('import_id', $importIds)->where('status_color', 'yellow')->count();

        $summaryMsg = count($createdImports).' file TXT berhasil diproses menggantikan data sebelumnya'
            .($fragRedCount > 0 ? " — PERINGATAN: Terdeteksi {$fragRedCount} kunjungan berindikasi fragmentasi ≤ 7 hari!" : '')
            .($fragYellowCount > 0 ? " ({$fragYellowCount} kunjungan perlu verifikasi manual)." : '.');

        $targetRoute = ($validated['redirect_to'] ?? 'upload') === 'fragmentation'
            ? route('fragmentation.index')
            : (! empty($mappingNeededImports) ? route('upload.preview', $mappingNeededImports[0]) : route('upload.index'));

        $redirect = redirect($targetRoute)->with('success', $summaryMsg);

        if (! empty($skippedErrors)) {
            $redirect->with('warning', 'Sebagian file dilewati: '.implode(' | ', $skippedErrors));
        }

        return $redirect;
    }

    public function preview(CasemixImport $import): View
    {
        $import->load(['parserProfile', 'user']);
        $targetFields = [
            'no_sep' => 'Nomor SEP (Wajib)',
            'no_peserta' => 'Nomor Kartu BPJS',
            'patient_name' => 'Nama Pasien',
            'patient_mrn' => 'No. Rekam Medis',
            'patient_nik' => 'NIK Pasien',
            'hospital_code' => 'Kode Rumah Sakit / Faskes',
            'hospital_name' => 'Nama Rumah Sakit',
            'admission_date' => 'Tanggal Masuk',
            'discharge_date' => 'Tanggal Keluar',
            'service_date' => 'Tanggal Pelayanan',
            'sep_date' => 'Tanggal SEP',
            'los_days' => 'Lama Rawat (LOS)',
            'jenis_pelayanan' => 'Jenis Pelayanan (RI/RJ)',
            'kelas_rawat' => 'Kelas Rawat',
            'poli_name' => 'Poli / Unit',
            'dpjp_name' => 'Nama DPJP',
            'primary_icd10' => 'Diagnosis Utama (ICD-10)',
            'secondary_icd10' => 'Diagnosis Sekunder',
            'icd9cm_list' => 'Prosedur Medis (ICD-9-CM)',
            'inacbg_code' => 'Kode INA-CBG',
            'inacbg_desc' => 'Deskripsi INA-CBG',
            'severity_level' => 'Severity Level',
            'tarif_inacbg' => 'Tarif INA-CBG',
            'tarif_rs' => 'Tarif Rumah Sakit',
            'claim_value' => 'Nilai Klaim',
            'approved_value' => 'Nilai Disetujui',
            'claim_status' => 'Status Klaim',
            'pending_actual_reason' => 'Alasan Pending Aktual',
        ];

        $connectivityStats = CasemixImport::activeModuleStats();

        return view('upload.preview', compact('import', 'targetFields', 'connectivityStats'));
    }

    public function applyMappingAndProcess(
        Request $request,
        CasemixImport $import,
        ClaimIngestionService $ingestionService,
        AuditTrailService $audit
    ): RedirectResponse {
        $mapping = $request->input('mapping', []);
        if (blank($mapping['no_sep'] ?? null)) {
            return back()->withErrors(['mapping' => 'Kolom Nomor SEP wajib dipetakan.']);
        }

        $override = array_filter($mapping, fn ($v) => filled($v));
        if (! empty($import->mapping_override['_use_default_hospital'])) {
            $override['_use_default_hospital'] = true;
        }

        $import->update([
            'mapping_override' => $override,
            'status' => 'pending',
        ]);

        $audit->log(
            action: 'txt_manual_mapping_applied',
            entityType: 'CasemixImport',
            entityId: $import->id,
            description: "Pemetaan kolom manual diterapkan untuk {$import->original_filename}.",
            newValues: $import->mapping_override,
            request: $request,
        );

        if ($request->input('process_mode', 'sync') === 'queue') {
            ProcessCasemixImportJob::dispatch($import->id);

            return redirect()->route('upload.preview', $import)
                ->with('success', 'Pemetaan disimpan. Proses parsing dijadwalkan ke Queue.');
        }

        $ingestionService->processImport($import);

        return redirect()->route('upload.preview', $import)
            ->with('success', "{$import->original_filename} berhasil diparsing dan dianalisis.");
    }

    public function progress(CasemixImport $import): JsonResponse
    {
        return response()->json([
            'id' => $import->id,
            'batch_code' => $import->batch_code,
            'status' => $import->status,
            'progress_percent' => $import->progress_percent,
            'total_rows' => $import->total_rows,
            'processed_rows' => $import->processed_rows,
            'failed_rows' => $import->failed_rows,
            'error_summary' => $import->error_summary ?? [],
        ]);
    }
}
