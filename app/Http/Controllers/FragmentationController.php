<?php

namespace App\Http\Controllers;

use App\Exports\FragmentationReportExport;
use App\Models\CasemixImport;
use App\Models\FragmentationEpisode;
use App\Models\FragmentationNotification;
use App\Models\FragmentationStatusLog;
use App\Models\FragmentationVisit;
use App\Models\ParserProfile;
use App\Models\SystemSetting;
use App\Services\Casemix\AuditTrailService;
use App\Services\Casemix\FragmentationAiService;
use App\Services\Casemix\FragmentationDayCalculator;
use App\Services\Casemix\FragmentationDetectionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FragmentationController extends Controller
{
    public function index(Request $request, FragmentationDayCalculator $calculator): View
    {
        $profiles = ParserProfile::where('is_active', true)->orderBy('name')->get();

        // Notifikasi aktif
        $unreadNotifications = FragmentationNotification::where('is_read', false)->latest()->get();

        // Base query untuk seluruh kunjungan RJ / fragmentasi aktif (satu dataset aktif)
        $kpiVisits = FragmentationVisit::query();

        $totalRjVisits = (clone $kpiVisits)->where('jenis_pelayanan', 'RJ')->count();

        $totalRepeatPatients = (clone $kpiVisits)
            ->where('jenis_pelayanan', 'RJ')
            ->select('patient_identity_key')
            ->groupBy('patient_identity_key')
            ->havingRaw('COUNT(*) >= 2')
            ->get()
            ->count();

        $indicatedLe7Visits = (clone $kpiVisits)->where('status_color', 'red')->count();
        $indicated1To3Days = (clone $kpiVisits)
            ->where('detection_category', 'indikasi_kuat_1_3')
            ->whereNotNull('days_since_previous')
            ->count();
        $indicated4To7Days = (clone $kpiVisits)
            ->where('detection_category', 'indikasi_kuat_4_7')
            ->whereNotNull('days_since_previous')
            ->count();
        $needsVerification = (clone $kpiVisits)->where('status_color', 'yellow')->count();

        $potentialPendingCount = (clone $kpiVisits)->where('status_color', 'red')->count();
        $potentialPendingValue = (float) (clone $kpiVisits)->where('status_color', 'red')->sum('claim_value');

        $kpis = [
            'total_rj_visits' => $totalRjVisits,
            'total_repeat_patients' => $totalRepeatPatients,
            'indicated_le_7' => $indicatedLe7Visits,
            'indicated_1_3' => $indicated1To3Days,
            'indicated_4_7' => $indicated4To7Days,
            'needs_verification' => $needsVerification,
            'potential_pending_count' => $potentialPendingCount,
            'potential_pending_value' => $potentialPendingValue,
        ];

        // Grafik 1: Tren indikasi fragmentasi per bulan
        $monthlyTrend = FragmentationVisit::query()
            ->select(
                DB::raw("DATE_FORMAT(COALESCE(service_date, created_at), '%Y-%m') as ym"),
                DB::raw("SUM(CASE WHEN status_color = 'red' THEN 1 ELSE 0 END) as red_count"),
                DB::raw("SUM(CASE WHEN status_color = 'yellow' THEN 1 ELSE 0 END) as yellow_count"),
                DB::raw('COUNT(*) as total_count')
            )
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        // Grafik 2: Indikasi berdasarkan Poli
        $byPoli = FragmentationVisit::query()
            ->where('status_color', 'red')
            ->select(DB::raw("COALESCE(NULLIF(poli_name, ''), 'Tidak Tercatat') as label"), DB::raw('COUNT(*) as total'))
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // Grafik 3: Indikasi berdasarkan Dokter
        $byDoctor = FragmentationVisit::query()
            ->where('status_color', 'red')
            ->select(DB::raw("COALESCE(NULLIF(dpjp_name, ''), 'Tidak Tercatat') as label"), DB::raw('COUNT(*) as total'))
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // Grafik 4: Indikasi berdasarkan Diagnosis ICD-10
        $byDiagnosis = FragmentationVisit::query()
            ->where('status_color', 'red')
            ->select(DB::raw("COALESCE(NULLIF(primary_icd10, ''), 'KOSONG') as label"), DB::raw('COUNT(*) as total'))
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // Grafik 5: Jumlah kunjungan berulang per pasien (top 10)
        $repeatPatientsChart = FragmentationVisit::query()
            ->where('jenis_pelayanan', 'RJ')
            ->select(
                'patient_identity_key',
                DB::raw('MAX(patient_name_masked) as patient_label'),
                DB::raw('MAX(no_peserta_masked) as card_label'),
                DB::raw('COUNT(*) as total_visits'),
                DB::raw("SUM(CASE WHEN status_color = 'red' THEN 1 ELSE 0 END) as red_visits")
            )
            ->groupBy('patient_identity_key')
            ->havingRaw('COUNT(*) >= 2')
            ->orderByDesc('total_visits')
            ->limit(10)
            ->get();

        // Filter Options
        $poliOptions = FragmentationVisit::whereNotNull('poli_name')->where('poli_name', '!=', '')->distinct()->orderBy('poli_name')->pluck('poli_name');
        $doctorOptions = FragmentationVisit::whereNotNull('dpjp_name')->where('dpjp_name', '!=', '')->distinct()->orderBy('dpjp_name')->pluck('dpjp_name');
        $diagnosisOptions = FragmentationVisit::whereNotNull('primary_icd10')->where('primary_icd10', '!=', '')->distinct()->orderBy('primary_icd10')->pluck('primary_icd10');

        // Tabel Hasil Deteksi (Terindeks & Pagination)
        $visitsQuery = FragmentationVisit::with(['episode', 'claim'])
            ->orderByRaw("FIELD(status_color, 'red', 'yellow', 'green')")
            ->orderByDesc('service_date')
            ->orderBy('id');

        if ($request->filled('search')) {
            $rawSearch = trim((string) $request->string('search'));
            $likeSearch = '%'.mb_strtolower($rawSearch).'%';
            $hashSearch = $calculator->hashIdentifier($rawSearch);

            $visitsQuery->where(function ($q) use ($rawSearch, $likeSearch, $hashSearch) {
                $q->where('no_sep', 'like', '%'.$rawSearch.'%')
                    ->orWhere('patient_name_search', 'like', $likeSearch)
                    ->orWhere('no_peserta_masked', 'like', '%'.$rawSearch.'%')
                    ->orWhere('patient_mrn_masked', 'like', '%'.$rawSearch.'%');

                if ($hashSearch !== null) {
                    $q->orWhere('no_peserta_hash', $hashSearch)
                        ->orWhere('patient_mrn_hash', $hashSearch)
                        ->orWhere('patient_nik_hash', $hashSearch);
                }
            });
        }
        if ($request->filled('date_from')) {
            $visitsQuery->whereDate('service_date', '>=', $request->string('date_from')->toString());
        }
        if ($request->filled('date_to')) {
            $visitsQuery->whereDate('service_date', '<=', $request->string('date_to')->toString());
        }
        if ($request->filled('poli')) {
            $visitsQuery->where('poli_name', $request->string('poli')->toString());
        }
        if ($request->filled('doctor')) {
            $visitsQuery->where('dpjp_name', $request->string('doctor')->toString());
        }
        if ($request->filled('diagnosis')) {
            $visitsQuery->where('primary_icd10', $request->string('diagnosis')->toString());
        }
        if ($request->filled('gap_range')) {
            $gapRange = $request->string('gap_range')->toString();
            match ($gapRange) {
                '0_3' => $visitsQuery->whereBetween('days_since_previous', [0, 3]),
                '4_7' => $visitsQuery->whereBetween('days_since_previous', [4, 7]),
                'le_7' => $visitsQuery->whereBetween('days_since_previous', [0, 7]),
                'gt_7' => $visitsQuery->where('days_since_previous', '>', 7),
                default => null,
            };
        }
        if ($request->filled('status_color')) {
            $visitsQuery->where('status_color', $request->string('status_color')->toString());
        }
        if ($request->filled('verification_status')) {
            $verStatus = $request->string('verification_status')->toString();
            $visitsQuery->whereHas('episode', fn ($q) => $q->where('verification_status', $verStatus));
        }

        $visits = $visitsQuery->paginate(20)->withQueryString();
        $verificationStatuses = FragmentationEpisode::VERIFICATION_STATUSES;

        return view('fragmentation.index', compact(
            'profiles',
            'unreadNotifications',
            'kpis',
            'monthlyTrend',
            'byPoli',
            'byDoctor',
            'byDiagnosis',
            'repeatPatientsChart',
            'poliOptions',
            'doctorOptions',
            'diagnosisOptions',
            'visits',
            'verificationStatuses'
        ));
    }

    public function show(FragmentationEpisode $episode): View
    {
        $episode->load(['visits.claim', 'statusLogs.user']);

        // Ambil seluruh riwayat kunjungan pasien di RS yang sama agar kronologi lengkap terlihat
        $allPatientVisits = FragmentationVisit::with(['episode', 'claim'])
            ->where('patient_identity_key', $episode->patient_identity_key)
            ->when(
                filled($episode->hospital_code),
                fn ($q) => $q->where('hospital_code', $episode->hospital_code),
                fn ($q) => $q->where('episode_id', $episode->id)
            )
            ->orderBy('service_date')
            ->orderBy('id')
            ->get();

        $verificationStatuses = FragmentationEpisode::VERIFICATION_STATUSES;

        return view('fragmentation.show', compact('episode', 'allPatientVisits', 'verificationStatuses'));
    }

    public function updateFollowup(
        Request $request,
        FragmentationEpisode $episode,
        AuditTrailService $audit
    ): RedirectResponse {
        $validated = $request->validate([
            'verification_status' => ['required', 'in:belum_diperiksa,sedang_diverifikasi,terindikasi_fragmentasi,perlu_klarifikasi,sudah_diverifikasi,selesai'],
            'officer_name' => ['required', 'string', 'max:120'],
            'verified_at' => ['nullable', 'date'],
            'verification_result' => ['nullable', 'string', 'max:150'],
            'verifier_notes' => ['nullable', 'string', 'max:2000'],
            'supporting_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,txt', 'max:10240'],
        ]);

        $oldStatus = $episode->verification_status;
        $docs = $episode->supporting_documents ?? [];

        if ($request->hasFile('supporting_document')) {
            $file = $request->file('supporting_document');
            $storedPath = 'fragmentation_docs/'.$episode->episode_code.'_'.now()->format('YmdHis').'_'.Str::random(6).'.'.$file->getClientOriginalExtension();
            Storage::disk('local')->put($storedPath, file_get_contents($file->getRealPath()));
            $docs[] = [
                'name' => $file->getClientOriginalName(),
                'path' => $storedPath,
                'uploaded_by' => $validated['officer_name'],
                'uploaded_at' => now()->format('Y-m-d H:i'),
            ];
        }

        $verifiedAt = ! empty($validated['verified_at']) ? $validated['verified_at'] : now();

        $episode->update([
            'verification_status' => $validated['verification_status'],
            'verifier_name' => $validated['officer_name'],
            'verified_at' => $verifiedAt,
            'verification_result' => $validated['verification_result'] ?? null,
            'verifier_notes' => $validated['verifier_notes'] ?? null,
            'supporting_documents' => $docs,
        ]);

        FragmentationStatusLog::create([
            'episode_id' => $episode->id,
            'user_id' => $request->user()?->id,
            'officer_name' => $validated['officer_name'],
            'old_status' => $oldStatus,
            'new_status' => $validated['verification_status'],
            'verification_result' => $validated['verification_result'] ?? null,
            'notes' => $validated['verifier_notes'] ?? null,
            'supporting_documents' => $docs,
        ]);

        $audit->log(
            action: 'fragmentation_followup_updated',
            entityType: 'FragmentationEpisode',
            entityId: $episode->id,
            noSep: $episode->visits()->value('no_sep'),
            description: "Status verifikasi episode {$episode->episode_code} diubah dari {$oldStatus} ke {$validated['verification_status']} oleh {$validated['officer_name']}.",
            oldValues: ['verification_status' => $oldStatus],
            newValues: [
                'verification_status' => $validated['verification_status'],
                'verification_result' => $validated['verification_result'] ?? null,
            ],
            request: $request,
        );

        return back()->with('success', 'Tindak lanjut verifikasi fragmentasi berhasil disimpan ke riwayat audit.');
    }

    public function downloadDocument(FragmentationEpisode $episode, int $docIndex): StreamedResponse
    {
        $docs = $episode->supporting_documents ?? [];
        if (! isset($docs[$docIndex]) || ! Storage::disk('local')->exists($docs[$docIndex]['path'])) {
            abort(404, 'Dokumen pendukung tidak ditemukan.');
        }

        return Storage::disk('local')->download($docs[$docIndex]['path'], $docs[$docIndex]['name']);
    }

    public function regenerateAi(
        Request $request,
        FragmentationEpisode $episode,
        FragmentationAiService $aiService,
        AuditTrailService $audit
    ): RedirectResponse {
        $episode->load('visits');
        $analysis = $aiService->analyzeEpisode($episode, $episode->visits, $episode->bpjs_context ?? []);
        $episode->update(['ai_analysis' => $analysis]);

        $audit->log(
            action: 'fragmentation_ai_regenerated',
            entityType: 'FragmentationEpisode',
            entityId: $episode->id,
            description: "Analisis AI episode fragmentasi {$episode->episode_code} diperbarui.",
            request: $request,
        );

        return back()->with('success', 'Analisis AI berbasis data aktual berhasil diperbarui.');
    }

    public function reanalyzeAll(
        Request $request,
        FragmentationDetectionService $detectionService,
        AuditTrailService $audit
    ): RedirectResponse {
        $summary = $detectionService->rebuildAll();

        $audit->log(
            action: 'fragmentation_reanalyzed_all',
            entityType: 'FragmentationEpisode',
            description: "Deteksi ulang seluruh data Rawat Jalan selesai ({$summary['evaluated_claims']} kunjungan dievaluasi, {$summary['visits_red']} berindikasi merah).",
            newValues: $summary,
            request: $request,
        );

        return back()->with('success', "Deteksi ulang selesai: {$summary['evaluated_claims']} kunjungan dievaluasi, {$summary['visits_red']} kunjungan berindikasi fragmentasi ≤ 7 hari.");
    }

    public function markNotificationRead(Request $request, FragmentationNotification $notification): RedirectResponse
    {
        $notification->update([
            'is_read' => true,
            'read_by' => $request->user()?->id,
            'read_at' => now(),
        ]);

        return back()->with('success', 'Peringatan fragmentasi telah ditandai sudah dibaca.');
    }

    public function exportExcel(Request $request, AuditTrailService $audit): BinaryFileResponse
    {
        $filters = $request->only(['date_from', 'date_to', 'status_color', 'diagnosis', 'poli']);

        $audit->log(
            action: 'fragmentation_report_excel',
            entityType: 'FragmentationEpisode',
            description: 'Laporan Excel Klaim Fragmentasi BPJS diunduh.',
            newValues: $filters,
            request: $request,
        );

        $filename = 'Laporan_Klaim_Fragmentasi_BPJS_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new FragmentationReportExport($filters), $filename);
    }

    public function exportPdf(Request $request, AuditTrailService $audit): Response
    {
        $filters = $request->only(['date_from', 'date_to', 'status_color', 'diagnosis', 'poli']);

        $visitQuery = FragmentationVisit::with('episode')
            ->orderByRaw("FIELD(status_color, 'red', 'yellow', 'green')")
            ->orderByDesc('service_date');

        if (! empty($filters['date_from'])) {
            $visitQuery->whereDate('service_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $visitQuery->whereDate('service_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['status_color'])) {
            $visitQuery->where('status_color', $filters['status_color']);
        }
        if (! empty($filters['diagnosis'])) {
            $visitQuery->where('primary_icd10', $filters['diagnosis']);
        }
        if (! empty($filters['poli'])) {
            $visitQuery->where('poli_name', $filters['poli']);
        }

        $visits = $visitQuery->get();
        $episodes = FragmentationEpisode::with('visits')
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('last_visit_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('first_visit_date', '<=', $filters['date_to']))
            ->when(! empty($filters['status_color']), fn ($q) => $q->where('severity_status', $filters['status_color']))
            ->orderByRaw("FIELD(severity_status, 'red', 'yellow', 'green')")
            ->latest('last_visit_date')
            ->get();

        $summary = [
            'hospital_name' => (string) SystemSetting::getValue('hospital_name', 'RSUD Harapan Nusantara'),
            'hospital_code' => (string) SystemSetting::getValue('hospital_code', '3171001'),
            'periode' => (! empty($filters['date_from']) || ! empty($filters['date_to']))
                ? ($filters['date_from'] ?? 'Awal').' s/d '.($filters['date_to'] ?? 'Sekarang')
                : 'Seluruh Periode Data',
            'patients_examined' => $visits->pluck('patient_identity_key')->unique()->count(),
            'repeat_visits_count' => $visits->whereNotNull('days_since_previous')->where('days_since_previous', '<=', 7)->count(),
            'indicated_le_7_count' => $visits->where('status_color', 'red')->count(),
            'verification_needed_count' => $visits->where('status_color', 'yellow')->count(),
            'potential_value' => (float) $visits->where('status_color', 'red')->sum('claim_value'),
        ];

        $audit->log(
            action: 'fragmentation_report_pdf',
            entityType: 'FragmentationEpisode',
            description: 'Laporan PDF Klaim Fragmentasi BPJS diunduh.',
            newValues: $filters,
            request: $request,
        );

        $pdf = Pdf::loadView('fragmentation.pdf', compact('summary', 'visits', 'episodes', 'filters'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Laporan_Klaim_Fragmentasi_BPJS_'.now()->format('Ymd_His').'.pdf');
    }
}
