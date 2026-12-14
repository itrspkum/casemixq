<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use App\Models\CasemixImport;
use App\Models\ClaimActionPlan;
use App\Models\ClaimDiagnosis;
use App\Models\ClaimFinancialAnalysis;
use App\Models\ClaimGrouping;
use App\Models\ClaimOptimizationStrategy;
use App\Models\ClaimProcedure;
use App\Models\ClaimPurification;
use App\Models\ClaimRecommendation;
use App\Models\ClaimRiskAssessment;
use App\Models\ClaimTariff;
use App\Models\CodingReference;
use App\Models\FragmentationEpisode;
use App\Models\FragmentationNotification;
use App\Models\FragmentationStatusLog;
use App\Models\FragmentationVisit;
use App\Models\TariffReference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ClaimIngestionService
{
    protected SmartTxtParserService $parser;
    protected ClaimAnalysisEngine $analysisEngine;
    protected PendingPredictionEngine $pendingEngine;
    protected RevenueOptimizationEngine $revenueEngine;
    protected OptimizationStrategyEngine $strategyEngine;
    protected AuditTrailService $auditTrail;

    public function __construct(
        SmartTxtParserService $parser,
        ClaimAnalysisEngine $analysisEngine,
        PendingPredictionEngine $pendingEngine,
        RevenueOptimizationEngine $revenueEngine,
        OptimizationStrategyEngine $strategyEngine,
        AuditTrailService $auditTrail
    )
    {
        $this->parser = $parser;
        $this->analysisEngine = $analysisEngine;
        $this->pendingEngine = $pendingEngine;
        $this->revenueEngine = $revenueEngine;
        $this->strategyEngine = $strategyEngine;
        $this->auditTrail = $auditTrail;
    }

    /**
     * Hapus seluruh data TXT dan hasil analisis/fragmentasi sebelumnya
     * agar hanya satu dataset TXT aktif yang digunakan di seluruh aplikasi.
     */
    public function clearAllExistingData(): void
    {
        $oldImports = CasemixImport::all(['id', 'stored_path']);
        foreach ($oldImports as $old) {
            if ($old->stored_path && Storage::disk('local')->exists($old->stored_path)) {
                Storage::disk('local')->delete($old->stored_path);
            }
        }

        $oldEpisodes = FragmentationEpisode::all(['id', 'supporting_documents']);
        foreach ($oldEpisodes as $ep) {
            foreach (($ep->supporting_documents ?? []) as $doc) {
                if (! empty($doc['path']) && Storage::disk('local')->exists($doc['path'])) {
                    Storage::disk('local')->delete($doc['path']);
                }
            }
        }

        DB::transaction(function () {
            FragmentationNotification::query()->delete();
            FragmentationStatusLog::query()->delete();
            FragmentationVisit::query()->delete();
            FragmentationEpisode::query()->delete();

            ClaimActionPlan::query()->delete();
            ClaimOptimizationStrategy::query()->delete();
            ClaimPurification::query()->delete();
            ClaimRiskAssessment::query()->delete();
            ClaimFinancialAnalysis::query()->delete();
            ClaimRecommendation::query()->delete();

            CasemixImport::query()->delete();
        });
    }

    public function processImport(CasemixImport $import): CasemixImport
    {
        $import->update([
            'status' => 'processing',
            'progress_percent' => 5,
            'started_at' => now(),
        ]);

        $rawContent = Storage::disk('local')->get($import->stored_path);
        if ($rawContent === null) {
            $import->update([
                'status' => 'failed',
                'error_summary' => [['row' => 0, 'message' => 'File TXT tidak ditemukan di penyimpanan privat.']],
                'completed_at' => now(),
            ]);

            return $import->fresh();
        }

        $parsed = $this->parser->parse(
            $rawContent,
            $import->parserProfile,
            $import->mapping_override
        );

        $records = $parsed['records'];
        $errors = $parsed['errors'];

        if (empty($records) && ! empty($parsed['meta']['mapping_required'])) {
            $import->update([
                'status' => 'mapping_required',
                'error_summary' => $errors,
                'progress_percent' => 10,
            ]);

            return $import->fresh();
        }

        $totalRows = count($records);
        $import->update([
            'total_rows' => $totalRows,
            'failed_rows' => count($errors),
            'error_summary' => $errors,
            'progress_percent' => 15,
        ]);

        if ($totalRows === 0) {
            $import->update([
                'status' => 'failed',
                'progress_percent' => 100,
                'completed_at' => now(),
            ]);

            return $import->fresh();
        }

        $codingLookup = CodingReference::where('is_active', true)->get()
            ->keyBy(fn ($r) => $r->code_system.':'.strtoupper($r->code));

        $tariffLookup = TariffReference::where('is_active', true)->get();

        // Clear previous partial claims if re-processing
        $import->claims()->delete();
        $import->optimizationStrategies()->delete();

        $processedCount = 0;

        $calculator = app(FragmentationDayCalculator::class);
        $useDefaultHospital = (bool) ($import->mapping_override['_use_default_hospital'] ?? false);
        $defaultHospCode = $useDefaultHospital ? (string) \App\Models\SystemSetting::getValue('hospital_code', '') : '';
        $defaultHospName = $useDefaultHospital ? (string) \App\Models\SystemSetting::getValue('hospital_name', '') : '';

        DB::transaction(function () use ($import, $records, $codingLookup, $tariffLookup, $totalRows, $calculator, $defaultHospCode, $defaultHospName, &$processedCount) {
            $seenSeps = [];

            foreach ($records as $index => $row) {
                $noSep = $row['no_sep'];
                $isDuplicateInBatch = isset($seenSeps[$noSep]);
                $seenSeps[$noSep] = true;

                $primaryRef = $row['primary_icd10']
                    ? $codingLookup->get('ICD10:'.strtoupper($row['primary_icd10']))
                    : null;

                $hospCode = $row['hospital_code'] ?: ($defaultHospCode !== '' ? $defaultHospCode : null);
                $hospName = $row['hospital_name'] ?: ($defaultHospName !== '' ? $defaultHospName : $hospCode);
                $patientName = $row['patient_name'];
                $patientNik = $row['patient_nik'] ?? null;

                $claim = CasemixClaim::create([
                    'import_id' => $import->id,
                    'user_id' => $import->user_id,
                    'hospital_code' => $hospCode,
                    'hospital_name' => $hospName,
                    'row_number' => $row['row_number'],
                    'no_sep' => $noSep,
                    'no_peserta_masked' => $this->maskCardNumber($row['no_peserta']),
                    'no_peserta_hash' => $calculator->hashIdentifier($row['no_peserta']),
                    'no_peserta_encrypted' => $row['no_peserta'],
                    'patient_name_encrypted' => $patientName,
                    'patient_name_masked' => $calculator->maskName($patientName),
                    'patient_name_search' => $patientName ? mb_strtolower(trim($patientName)) : null,
                    'patient_mrn_masked' => $this->maskMrn($row['patient_mrn']),
                    'patient_mrn_hash' => $calculator->hashIdentifier($row['patient_mrn']),
                    'patient_nik_masked' => $calculator->maskValue($patientNik, 4, 4),
                    'patient_nik_encrypted' => $patientNik,
                    'patient_nik_hash' => $calculator->hashIdentifier($patientNik),
                    'admission_date' => $row['admission_date'],
                    'discharge_date' => $row['discharge_date'],
                    'service_date' => $row['service_date'],
                    'sep_date' => $row['sep_date'] ?? $row['service_date'],
                    'los_days' => $row['los_days'],
                    'jenis_pelayanan' => $row['jenis_pelayanan'],
                    'kelas_rawat' => $row['kelas_rawat'],
                    'poli_name' => $row['poli_name'],
                    'dpjp_code' => $row['dpjp_code'],
                    'dpjp_name' => $row['dpjp_name'],
                    'discharge_status' => $row['discharge_status'],
                    'primary_icd10' => $row['primary_icd10'],
                    'primary_icd10_desc' => optional($primaryRef)->description_id,
                    'secondary_icd10_list' => $row['secondary_icd10_list'],
                    'icd9cm_list' => $row['icd9cm_list'],
                    'inacbg_code' => $row['inacbg_code'],
                    'inacbg_desc' => $row['inacbg_desc'],
                    'severity_level' => $row['severity_level'],
                    'tarif_inacbg' => $row['tarif_inacbg'],
                    'tarif_rs' => $row['tarif_rs'],
                    'claim_value' => $row['claim_value'],
                    'approved_value' => $row['approved_value'],
                    'claim_status' => $row['claim_status'],
                    'pending_actual_reason' => $row['pending_actual_reason'],
                    'grouper_status' => $row['grouper_status'],
                    'grouper_payload' => [
                        'duplicate_in_batch' => $isDuplicateInBatch,
                    ],
                    'has_medical_record_attached' => false,
                    'verification_status' => 'unverified',
                    'raw_record_encrypted' => json_encode($row['raw_record'], JSON_UNESCAPED_UNICODE),
                ]);

                // Store Diagnoses
                if (filled($row['primary_icd10'])) {
                    ClaimDiagnosis::create([
                        'claim_id' => $claim->id,
                        'sequence' => 1,
                        'is_primary' => true,
                        'icd10_code' => $row['primary_icd10'],
                        'description' => optional($primaryRef)->description_id,
                        'diagnosis_type' => 'primary',
                        'documented_in_resume' => null,
                        'verification_status' => 'perlu_verifikasi',
                    ]);
                }

                foreach ($row['secondary_icd10_list'] as $seq => $secCode) {
                    $secRef = $codingLookup->get('ICD10:'.strtoupper($secCode));
                    $diagType = (optional($secRef)->is_mcc || optional($secRef)->is_cc) ? 'comorbidity' : 'secondary';
                    ClaimDiagnosis::create([
                        'claim_id' => $claim->id,
                        'sequence' => $seq + 2,
                        'is_primary' => false,
                        'icd10_code' => $secCode,
                        'description' => optional($secRef)->description_id,
                        'diagnosis_type' => $diagType,
                        'documented_in_resume' => null,
                        'verification_status' => 'perlu_verifikasi',
                    ]);
                }

                // Store Procedures
                foreach ($row['icd9cm_list'] as $seq => $procCode) {
                    $procRef = $codingLookup->get('ICD9CM:'.strtoupper($procCode));
                    ClaimProcedure::create([
                        'claim_id' => $claim->id,
                        'sequence' => $seq + 1,
                        'icd9cm_code' => $procCode,
                        'description' => optional($procRef)->description_id,
                        'procedure_date' => $row['service_date'],
                        'documented_in_report' => null,
                        'verification_status' => 'perlu_verifikasi',
                    ]);
                }

                // Store Grouping & Tariff Baseline
                $cmgCode = $row['inacbg_code'] ? substr($row['inacbg_code'], 0, 1) : null;
                $matchedTariff = $this->findReferenceTariff($tariffLookup, $row['inacbg_code'], $row['jenis_pelayanan'], $row['kelas_rawat'], $row['severity_level']);

                ClaimGrouping::create([
                    'claim_id' => $claim->id,
                    'cmg_code' => $cmgCode,
                    'cmg_desc' => $this->cmgLabel($cmgCode),
                    'inacbg_code' => $row['inacbg_code'],
                    'inacbg_desc' => $row['inacbg_desc'] ?? optional($matchedTariff)->description,
                    'severity_level' => $row['severity_level'],
                    'grouping_match_status' => $row['inacbg_code'] ? 'match' : 'review_needed',
                ]);

                $refAmount = (float) (optional($matchedTariff)->tariff_amount ?? $row['tarif_inacbg']);
                $tarifDiff = (float) $row['tarif_inacbg'] - (float) $row['tarif_rs'];

                ClaimTariff::create([
                    'claim_id' => $claim->id,
                    'tarif_inacbg' => $row['tarif_inacbg'],
                    'tarif_rs' => $row['tarif_rs'],
                    'tarif_diff' => $tarifDiff,
                    'reference_tariff_min' => $refAmount,
                    'reference_tariff_max' => $refAmount,
                    'reference_tariff_expected' => $refAmount,
                    'claim_value' => $row['claim_value'],
                    'approved_value' => $row['approved_value'],
                    'tariff_status' => $this->determineTariffStatus((float) $row['tarif_inacbg'], (float) $row['tarif_rs'], $refAmount),
                ]);

                // Run Intelligence Engines per claim
                $analysisResult = $this->analysisEngine->analyzeClaim($claim, $codingLookup, $tariffLookup, $isDuplicateInBatch);
                $this->pendingEngine->assessClaim($claim, $analysisResult, $codingLookup, $isDuplicateInBatch);
                $this->revenueEngine->analyzeClaim($claim, $analysisResult, $tariffLookup);

                $processedCount++;
                if ($processedCount % 10 === 0 || $processedCount === $totalRows) {
                    $pct = 15 + (int) round(($processedCount / $totalRows) * 70);
                    $import->update([
                        'processed_rows' => $processedCount,
                        'progress_percent' => min(85, $pct),
                    ]);
                }
            }
        });

        // Generate Strategies, Action Plans, and Executive Summary
        $import->update(['progress_percent' => 90]);
        $this->strategyEngine->generateForImport($import->fresh());

        // Jalankan deteksi otomatis klaim fragmentasi BPJS (<= 7 hari Rawat Jalan)
        app(FragmentationDetectionService::class)->evaluateForImport($import->fresh(), true);

        // Jalankan purifikasi kebersihan berkas (duplikasi, kelengkapan, SEP hari libur)
        app(PurificationService::class)->evaluateAll();

        $import->update([
            'status' => 'analyzed',
            'processed_rows' => $processedCount,
            'progress_percent' => 100,
            'completed_at' => now(),
        ]);

        $this->auditTrail->log('import_analyzed', 'CasemixImport', $import->id, null, "Analisis otomatis batch {$import->batch_code} selesai ({$processedCount} klaim).", null, ['total_rows' => $totalRows, 'processed_rows' => $processedCount, 'failed_rows' => count($errors)], $import->user_id);

        return $import->fresh();
    }

    protected function findReferenceTariff($tariffLookup, ?string $inacbgCode, ?string $serviceType, string $kelas, int $severity): ?TariffReference
    {
        if (! $inacbgCode) {
            return null;
        }

        return $tariffLookup->first(function (TariffReference $t) use ($inacbgCode, $kelas, $severity) {
            return strtoupper($t->inacbg_code) === strtoupper($inacbgCode)
                && (string) $t->kelas_rawat === (string) $kelas
                && (int) $t->severity_level === $severity;
        }) ?? $tariffLookup->first(fn (TariffReference $t) => strtoupper($t->inacbg_code) === strtoupper($inacbgCode));
    }

    protected function determineTariffStatus(float $tarifInacbg, float $tarifRs, float $refAmount): string
    {
        if ($refAmount > 0 && $tarifInacbg > 0 && abs($tarifInacbg - $refAmount) > 50000) {
            return 'discrepancy';
        }
        if ($tarifRs > 0 && $tarifInacbg > 0 && $tarifInacbg < ($tarifRs * 0.7)) {
            return 'over_rs_tariff';
        }

        return 'normal';
    }

    protected function maskCardNumber(?string $card): ?string
    {
        if (blank($card)) {
            return null;
        }
        $len = strlen($card);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return substr($card, 0, 3).str_repeat('*', $len - 6).substr($card, -3);
    }

    protected function maskMrn(?string $mrn): ?string
    {
        if (blank($mrn)) {
            return null;
        }
        $len = strlen($mrn);
        if ($len <= 3) {
            return str_repeat('*', $len);
        }

        return str_repeat('*', $len - 3).substr($mrn, -3);
    }

    protected function cmgLabel(?string $cmg): ?string
    {
        switch ($cmg) {
            case 'A':
                return 'Infeksi & Parasit';
            case 'B':
                return 'Sistem Hepatobilier & Pankreas';
            case 'C':
                return 'Mieloproliferatif & Neoplasma';
            case 'D':
                return 'Darah & Organ Pembentuk Darah';
            case 'E':
                return 'Endokrin, Nutrisi & Metabolik';
            case 'F':
                return 'Kesehatan Jiwa & Perilaku';
            case 'G':
                return 'Sistem Saraf';
            case 'H':
                return 'Mata & Adneksa';
            case 'I':
                return 'Sistem Kardiovaskular';
            case 'J':
                return 'Sistem Pernapasan';
            case 'K':
                return 'Sistem Pencernaan';
            case 'L':
                return 'Kulit & Jaringan Subkutan';
            case 'M':
                return 'Muskuloskeletal & Jaringan Ikat';
            case 'N':
                return 'Sistem Ginjal & Saluran Kemih';
            case 'O':
                return 'Persalinan & Kehamilan';
            case 'P':
                return 'Perinatal';
            case 'Q':
                return 'Rawat Jalan / Layanan Lainnya';
            default:
                return null;
        }
    }
}
