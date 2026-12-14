<?php

namespace App\Services\Casemix;

use App\Models\CasemixImport;
use App\Models\ClaimActionPlan;
use App\Models\ClaimOptimizationStrategy;
use Illuminate\Support\Collection;

class OptimizationStrategyEngine
{
    protected AiEngineService $aiEngine;

    public function __construct(AiEngineService $aiEngine)
    {
        $this->aiEngine = $aiEngine;
    }

    public function generateForImport(CasemixImport $import): void
    {
        $claims = $import->claims()
            ->with(['riskAssessment', 'recommendations', 'financialAnalysis', 'grouping'])
            ->get();

        if ($claims->isEmpty()) {
            return;
        }

        $totalClaims = $claims->count();
        $totalClaimValue = (float) $claims->sum('claim_value');
        $totalTarifRs = (float) $claims->sum('tarif_rs');
        $approvedValue = (float) $claims->sum(fn ($c) => optional($c->financialAnalysis)->approved_value ?? 0);
        $actualPendingClaims = $claims->where('claim_status', 'pending_actual');
        $actualPendingValue = (float) $actualPendingClaims->sum('claim_value');
        $rejectedValue = (float) $claims->where('claim_status', 'rejected')->sum('claim_value');
        $potentialLoss = (float) $claims->sum(fn ($c) => optional($c->financialAnalysis)->potential_revenue_loss ?? 0);
        $conservativeOpt = (float) $claims->sum(fn ($c) => optional($c->financialAnalysis)->conservative_optimization ?? 0);
        $moderateOpt = (float) $claims->sum(fn ($c) => optional($c->financialAnalysis)->moderate_optimization ?? 0);
        $potentialOpt = (float) $claims->sum(fn ($c) => optional($c->financialAnalysis)->potential_after_verification ?? 0);

        $highRiskClaims = $claims->filter(fn ($c) => in_array(optional($c->riskAssessment)->risk_category, ['TINGGI', 'SANGAT_TINGGI'], true));
        $undercodingRecs = $claims->flatMap->recommendations->filter(fn ($r) => str_contains($r->issue_type, 'undercoding') || str_contains($r->issue_type, 'prosedur') || str_contains($r->issue_type, 'severity'));

        $strategies = [];

        // 1. POLA DIAGNOSIS
        $topDiagnoses = $claims->groupBy('primary_icd10')
            ->map(fn (Collection $g, $code) => ['code' => $code ?: 'KOSONG', 'count' => $g->count(), 'value' => (float) $g->sum('claim_value')])
            ->sortByDesc('count')->take(5)->values()->all();
        $nonspecificCount = $claims->filter(fn ($c) => str_ends_with((string) $c->primary_icd10, '.9'))->count();
        $strategies[] = [
            'strategy_dimension' => 'pola_diagnosis',
            'title' => 'Audit Konsistensi & Spesifisitas Diagnosis Utama (ICD-10)',
            'finding' => "Ditemukan {$nonspecificCount} dari {$totalClaims} klaim menggunakan kode diagnosis utama tidak spesifik (.9).",
            'supporting_data' => ['top_diagnoses' => $topDiagnoses, 'nonspecific_count' => $nonspecificCount],
            'recommendation' => 'Lakukan audit kesesuaian kode ICD-10 yang paling sering muncul agar penulisan diagnosis oleh DPJP lebih spesifik sesuai bukti klinis resmi.',
            'responsible_unit' => 'Instalasi Rekam Medis & Komite Medis',
            'priority' => $nonspecificCount > ($totalClaims * 0.25) ? 'TINGGI' : 'SEDANG',
            'target_days' => 30,
            'estimated_financial_impact' => round($conservativeOpt * 0.25, 2),
            'affected_claims_count' => $nonspecificCount,
        ];

        // 2. SEVERITY LEVEL
        $sev1HighLos = $claims->filter(fn ($c) => $c->jenis_pelayanan === 'RI' && (int) $c->severity_level === 1 && (int) $c->los_days >= 5)->count();
        $sevUpgradeCandidates = $claims->filter(fn ($c) => optional($c->grouping)->suggested_severity_level > $c->severity_level);
        $strategies[] = [
            'strategy_dimension' => 'severity_level',
            'title' => 'Evaluasi Kepatuhan Dokumentasi Komorbiditas & Severity Level',
            'finding' => "{$sevUpgradeCandidates->count()} klaim terindikasi memiliki kode CC/MCC namun tercatat pada Severity Level rendah, serta {$sev1HighLos} klaim RI Severity I memiliki LOS >= 5 hari.",
            'supporting_data' => ['severity_review_candidates' => $sevUpgradeCandidates->count(), 'sev1_long_los' => $sev1HighLos],
            'recommendation' => 'Verifikasi rekam medis pasien rawat inap berlama rawat panjang; bila komorbiditas/komplikasi benar ada dan tertatalaksana, lakukan re-grouping resmi.',
            'responsible_unit' => 'Tim Casemix & Medical Coder',
            'priority' => 'TINGGI',
            'target_days' => 14,
            'estimated_financial_impact' => round((float) $sevUpgradeCandidates->sum(fn ($c) => optional($c->financialAnalysis)->potential_after_verification ?? 0), 2),
            'affected_claims_count' => max($sev1HighLos, $sevUpgradeCandidates->count()),
        ];

        // 3. UNDERCODING
        $undercodingClaimIds = $undercodingRecs->pluck('claim_id')->unique();
        $strategies[] = [
            'strategy_dimension' => 'undercoding',
            'title' => 'Verifikasi Potensi Undercoding Diagnosis & Prosedur Medis',
            'finding' => "{$undercodingClaimIds->count()} klaim memiliki indikasi diagnosis sekunder atau tindakan penunjang/operatif yang perlu diverifikasi ulang pada berkas medis.",
            'supporting_data' => ['affected_claims' => $undercodingClaimIds->count(), 'potential_value' => $potentialOpt],
            'recommendation' => 'Periksa laporan operasi, hasil laboratorium, dan radiologi untuk memastikan seluruh pelayanan yang sah telah dikode sesuai aturan BPJS.',
            'responsible_unit' => 'Medical Coder & Verifikator Internal',
            'priority' => 'KRITIS',
            'target_days' => 14,
            'estimated_financial_impact' => round($moderateOpt, 2),
            'affected_claims_count' => $undercodingClaimIds->count(),
        ];

        // 4. DOKUMENTASI MEDIS
        $needDocCount = $claims->filter(fn ($c) => ! $c->has_medical_record_attached && (optional($c->riskAssessment)->pending_risk_score ?? 0) >= 31)->count();
        $strategies[] = [
            'strategy_dimension' => 'dokumentasi_medis',
            'title' => 'Penguatan Kelengkapan Resume Medis & Dokumen Penunjang',
            'finding' => "{$needDocCount} klaim berisiko memerlukan verifikasi kelengkapan resume medis DPJP, hasil lab, atau expertise radiologi.",
            'supporting_data' => ['claims_requiring_doc_check' => $needDocCount],
            'recommendation' => 'Terapkan checklist kelengkapan resume medis (diagnosis utama, sekunder, prosedur, hasil penunjang kritis) maksimal 1x24 jam pasca-pulang.',
            'responsible_unit' => 'Komite Medis & Instalasi Rekam Medis',
            'priority' => 'TINGGI',
            'target_days' => 30,
            'estimated_financial_impact' => round($actualPendingValue * 0.6, 2),
            'affected_claims_count' => $needDocCount,
        ];

        // 5. POLA TARIF
        $costOverrunClaims = $claims->filter(fn ($c) => (float) $c->tarif_rs > (float) $c->tarif_inacbg && (float) $c->tarif_inacbg > 0);
        $strategies[] = [
            'strategy_dimension' => 'pola_tarif',
            'title' => 'Analisis Kelompok INA-CBG dengan Selisih Tarif RS Tinggi',
            'finding' => "{$costOverrunClaims->count()} klaim menunjukkan tarif billing RS melebihi tarif INA-CBG, dengan total selisih Rp ".number_format((float) $costOverrunClaims->sum(fn ($c) => (float) $c->tarif_rs - (float) $c->tarif_inacbg), 0, ',', '.').'.',
            'supporting_data' => ['overrun_count' => $costOverrunClaims->count()],
            'recommendation' => 'Evaluasi clinical pathway, efisiensi obat/alkes, dan pastikan tidak ada prosedur atau komorbiditas sah yang terlewat di coding.',
            'responsible_unit' => 'Direktorat Keuangan & Tim Kendali Mutu Kendali Biaya (KMKB)',
            'priority' => 'SEDANG',
            'target_days' => 45,
            'estimated_financial_impact' => round($conservativeOpt * 0.4, 2),
            'affected_claims_count' => $costOverrunClaims->count(),
        ];

        // 6. POLA PENDING
        $topPendingTypes = $claims->groupBy(fn ($c) => optional($c->riskAssessment)->primary_pending_type ?? 'pending_resume_medis')
            ->map(fn (Collection $g, $k) => ['type' => PendingPredictionEngine::CATEGORIES[$k] ?? $k, 'count' => $g->count()])
            ->sortByDesc('count')->take(5)->values()->all();
        $strategies[] = [
            'strategy_dimension' => 'pola_pending',
            'title' => 'Mitigasi Penyebab Utama Potensi Pending & Pending Aktual',
            'finding' => "Terdapat {$actualPendingClaims->count()} klaim pending aktual (Rp ".number_format($actualPendingValue, 0, ',', '.').") dan {$highRiskClaims->count()} klaim berisiko pending tinggi/sangat tinggi.",
            'supporting_data' => ['top_pending_types' => $topPendingTypes, 'actual_pending_count' => $actualPendingClaims->count()],
            'recommendation' => 'Prioritaskan penyelesaian klaim pending aktual dan lakukan pra-verifikasi internal khusus pada kategori risiko pending dominan.',
            'responsible_unit' => 'Tim Verifikator Internal & Casemix',
            'priority' => 'KRITIS',
            'target_days' => 7,
            'estimated_financial_impact' => round($actualPendingValue, 2),
            'affected_claims_count' => $actualPendingClaims->count() + $highRiskClaims->count(),
        ];

        // 7. ANALISIS POLI
        $poliBreakdown = $claims->groupBy(fn ($c) => $c->poli_name ?: 'Rawat Inap / Umum')
            ->map(fn (Collection $g, $p) => [
                'poli' => $p,
                'claims' => $g->count(),
                'avg_risk' => round((float) $g->avg(fn ($c) => optional($c->riskAssessment)->pending_risk_score ?? 0), 1),
                'value' => (float) $g->sum('claim_value'),
            ])->sortByDesc('claims')->take(5)->values()->all();
        $strategies[] = [
            'strategy_dimension' => 'analisis_poli',
            'title' => 'Perbandingan Performa Klaim & Risiko Antar-Poli / Unit',
            'finding' => 'Analisis distribusi klaim antar-unit menunjukkan variasi skor risiko pending rata-rata per poli/instalasi.',
            'supporting_data' => ['poli_breakdown' => $poliBreakdown],
            'recommendation' => 'Lakukan pendampingan koding dan kelengkapan SEP khusus pada poli/unit dengan skor risiko pending rata-rata tertinggi.',
            'responsible_unit' => 'Kepala Instalasi Rawat Jalan / Rawat Inap',
            'priority' => 'SEDANG',
            'target_days' => 30,
            'estimated_financial_impact' => round($conservativeOpt * 0.2, 2),
            'affected_claims_count' => $highRiskClaims->count(),
        ];

        // 8. ANALISIS DOKTER
        $dpjpBreakdown = $claims->groupBy(fn ($c) => $c->dpjp_name ?: 'DPJP Tidak Tercatat')
            ->map(fn (Collection $g, $d) => [
                'dpjp' => $d,
                'claims' => $g->count(),
                'high_risk' => $g->filter(fn ($c) => (optional($c->riskAssessment)->pending_risk_score ?? 0) >= 61)->count(),
            ])->sortByDesc('high_risk')->take(5)->values()->all();
        $strategies[] = [
            'strategy_dimension' => 'analisis_dokter',
            'title' => 'Edukasi Kelengkapan Dokumentasi Klinis DPJP',
            'finding' => 'Teridentifikasi pola variasi kelengkapan diagnosis sekunder dan dokumentasi penunjang antar DPJP.',
            'supporting_data' => ['dpjp_breakdown' => $dpjpBreakdown],
            'recommendation' => 'Sampaikan umpan balik terstruktur dan sosialisasi kaidah dokumentasi klinis INA-CBG pada pertemuan rutin Komite Medis.',
            'responsible_unit' => 'Komite Medis & Direktur Pelayanan Medik',
            'priority' => 'SEDANG',
            'target_days' => 30,
            'estimated_financial_impact' => round($moderateOpt * 0.35, 2),
            'affected_claims_count' => $highRiskClaims->count(),
        ];

        // 9. ANALISIS RAWAT INAP
        $riClaims = $claims->where('jenis_pelayanan', 'RI');
        $strategies[] = [
            'strategy_dimension' => 'analisis_rawat_inap',
            'title' => 'Audit Klaim Rawat Inap (LOS, Diagnosis, Prosedur & Severity)',
            'finding' => "Tercatat {$riClaims->count()} klaim Rawat Inap dengan rata-rata LOS ".round((float) ($riClaims->avg('los_days') ?? 0), 1).' hari dan nilai klaim Rp '.number_format((float) $riClaims->sum('claim_value'), 0, ',', '.').'.',
            'supporting_data' => ['ri_count' => $riClaims->count(), 'avg_los' => round((float) ($riClaims->avg('los_days') ?? 0), 1)],
            'recommendation' => 'Fokuskan audit berkas pada kasus rawat inap dengan LOS >= 5 hari atau kasus berisiko tinggi (Sepsis, Stroke, SC, Gagal Napas).',
            'responsible_unit' => 'Unit Casemix & Bidang Keperawatan/Medik',
            'priority' => 'TINGGI',
            'target_days' => 21,
            'estimated_financial_impact' => round($moderateOpt * 0.5, 2),
            'affected_claims_count' => $riClaims->count(),
        ];

        // 10. ANALISIS RAWAT JALAN
        $rjClaims = $claims->where('jenis_pelayanan', 'RJ');
        $strategies[] = [
            'strategy_dimension' => 'analisis_rawat_jalan',
            'title' => 'Audit Konsistensi Klaim & Kelengkapan SEP Rawat Jalan',
            'finding' => "Tercatat {$rjClaims->count()} klaim Rawat Jalan dengan total nilai Rp ".number_format((float) $rjClaims->sum('claim_value'), 0, ',', '.').'.',
            'supporting_data' => ['rj_count' => $rjClaims->count()],
            'recommendation' => 'Pastikan kesesuaian poli tujuan, kode tindakan penunjang diagnostik/HD rawat jalan, serta kelengkapan SEP.',
            'responsible_unit' => 'Unit Pendaftaran & Verifikator Rawat Jalan',
            'priority' => 'RENDAH',
            'target_days' => 30,
            'estimated_financial_impact' => round((float) $rjClaims->sum(fn ($c) => optional($c->financialAnalysis)->potential_after_verification ?? 0), 2),
            'affected_claims_count' => $rjClaims->count(),
        ];

        foreach ($strategies as $s) {
            $strategy = ClaimOptimizationStrategy::create(array_merge($s, [
                'import_id' => $import->id,
                'ai_generated' => true,
            ]));

            if (in_array($s['priority'], ['KRITIS', 'TINGGI'], true)) {
                ClaimActionPlan::create([
                    'import_id' => $import->id,
                    'strategy_id' => $strategy->id,
                    'title' => $s['title'],
                    'finding' => $s['finding'],
                    'recommendation' => $s['recommendation'],
                    'pic' => $s['responsible_unit'],
                    'priority' => $s['priority'] === 'KRITIS' ? 'Kritis' : 'Tinggi',
                    'target_days' => $s['target_days'],
                    'due_date' => now()->addDays($s['target_days'])->toDateString(),
                    'success_indicator' => 'Penurunan proporsi klaim bermasalah/pending pada dimensi '.$s['strategy_dimension'].' minimal 50% dalam '.$s['target_days'].' hari.',
                    'status' => 'belum_dikerjakan',
                    'created_by' => $import->user_id,
                ]);
            }
        }

        // Build Executive Narrative via AiEngineService
        $fallbackNarrative = "Berdasarkan analisis terhadap {$totalClaims} klaim pada batch {$import->batch_code}, total nilai klaim tercatat sebesar Rp "
            .number_format($totalClaimValue, 0, ',', '.').' dengan total billing RS Rp '.number_format($totalTarifRs, 0, ',', '.').'. '
            ."Sebanyak {$actualPendingClaims->count()} klaim berstatus pending aktual senilai Rp ".number_format($actualPendingValue, 0, ',', '.')
            .", dan {$highRiskClaims->count()} klaim diprediksi memiliki risiko pending tinggi hingga sangat tinggi yang memerlukan verifikasi rekam medis segera.\n\n"
            .'Dari sisi optimalisasi pendapatan legal berbasis tarif resmi dan kaidah INA-CBG, estimasi konservatif peningkatan/pemulihan klaim mencapai Rp '
            .number_format($conservativeOpt, 0, ',', '.').', skenario moderat Rp '.number_format($moderateOpt, 0, ',', '.')
            .', serta potensi maksimal setelah verifikasi berkas medis sebesar Rp '.number_format($potentialOpt, 0, ',', '.').'.';

        $aiNarrative = $this->aiEngine->generateExecutiveNarrative([
            'total_claims' => $totalClaims,
            'total_claim_value' => $totalClaimValue,
            'total_tarif_rs' => $totalTarifRs,
            'approved_value' => $approvedValue,
            'actual_pending_count' => $actualPendingClaims->count(),
            'actual_pending_value' => $actualPendingValue,
            'high_risk_count' => $highRiskClaims->count(),
            'potential_loss' => $potentialLoss,
            'conservative_optimization' => $conservativeOpt,
            'moderate_optimization' => $moderateOpt,
            'potential_after_verification' => $potentialOpt,
        ], $fallbackNarrative);

        $import->update([
            'ai_executive_summary' => [
                'provider' => $aiNarrative['provider'],
                'narrative' => $aiNarrative['narrative'],
                'metrics' => [
                    'total_claims' => $totalClaims,
                    'total_claim_value' => $totalClaimValue,
                    'total_tarif_rs' => $totalTarifRs,
                    'approved_value' => $approvedValue,
                    'actual_pending_count' => $actualPendingClaims->count(),
                    'actual_pending_value' => $actualPendingValue,
                    'rejected_value' => $rejectedValue,
                    'high_risk_count' => $highRiskClaims->count(),
                    'potential_loss' => $potentialLoss,
                    'conservative_optimization' => $conservativeOpt,
                    'moderate_optimization' => $moderateOpt,
                    'potential_after_verification' => $potentialOpt,
                ],
                'generated_at' => now()->toIso8601String(),
            ],
        ]);
    }
}
