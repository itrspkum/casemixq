<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use App\Models\SystemSetting;
use Illuminate\Support\Collection;

class ExecutiveAnalyticsService
{
    public function getFilteredClaims(array $filters = []): Collection
    {
        $query = CasemixClaim::with([
            'riskAssessment',
            'financialAnalysis',
            'recommendations',
            'fragmentationVisit',
            'purification',
        ]);

        if (! empty($filters['jenis_pelayanan'])) {
            $query->where('jenis_pelayanan', $filters['jenis_pelayanan']);
        }
        if (! empty($filters['dpjp_name'])) {
            $query->where('dpjp_name', $filters['dpjp_name']);
        }
        if (! empty($filters['search'])) {
            $s = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($s) {
                $q->where('no_sep', 'like', $s)
                    ->orWhere('primary_icd10', 'like', $s)
                    ->orWhere('inacbg_code', 'like', $s)
                    ->orWhere('dpjp_name', 'like', $s)
                    ->orWhere('poli_name', 'like', $s);
            });
        }

        return $query->orderBy('service_date')->orderBy('id')->get();
    }

    /**
     * 1. Ikhtisar Peluang & Risiko (Rupiah)
     */
    public function getOpportunitiesAndRisks(Collection $claims): array
    {
        $totalInacbg = (float) $claims->sum('tarif_inacbg');
        $totalRs = (float) $claims->sum('tarif_rs');
        $totalClaimValue = (float) $claims->sum('claim_value');

        $conservativeGain = (float) $claims->sum(fn ($c) => (float) (optional($c->financialAnalysis)->conservative_optimization ?? 0));
        $moderateGain = (float) $claims->sum(fn ($c) => (float) (optional($c->financialAnalysis)->moderate_optimization ?? 0));
        $potentialGain = (float) $claims->sum(fn ($c) => (float) (optional($c->financialAnalysis)->potential_after_verification ?? 0));

        $actualPendingVal = (float) $claims->where('claim_status', 'pending_actual')->sum('claim_value');
        $rejectedVal = (float) $claims->where('claim_status', 'rejected')->sum('claim_value');
        $highRiskAiVal = (float) $claims->filter(fn ($c) => in_array(optional($c->riskAssessment)->risk_category, ['TINGGI', 'SANGAT_TINGGI'], true) && $c->claim_status !== 'pending_actual')->sum('claim_value');
        $fragmentationVal = (float) $claims->filter(fn ($c) => optional($c->fragmentationVisit)->status_color === 'red')->sum('claim_value');
        $purificationRiskVal = (float) $claims->filter(fn ($c) => $c->purification && $c->purification->purification_status !== 'BERSIH')->sum('claim_value');
        $lossDeficitVal = (float) $claims->sum(fn ($c) => min(0, (float) $c->tarif_inacbg - (float) $c->tarif_rs));

        // Rincian peluang berdasarkan jenis temuan
        $recBuckets = $claims->flatMap(fn ($c) => $c->recommendations)
            ->groupBy('issue_type')
            ->map(fn (Collection $items, string $type) => [
                'issue_type' => $type,
                'label' => strtoupper(str_replace('_', ' ', $type)),
                'count' => $items->count(),
                'impact' => (float) $items->sum('financial_impact'),
            ])
            ->sortByDesc('impact')
            ->values();

        $topOpportunityClaims = $claims->filter(fn ($c) => (float) (optional($c->financialAnalysis)->potential_after_verification ?? 0) > 0)
            ->sortByDesc(fn ($c) => (float) $c->financialAnalysis->potential_after_verification)
            ->take(15)
            ->values();

        $topRiskClaims = $claims->filter(fn ($c) => (optional($c->riskAssessment)->pending_risk_score ?? 0) >= 50 || $c->claim_status === 'pending_actual' || ((float) $c->tarif_inacbg - (float) $c->tarif_rs) < -2000000)
            ->sortByDesc(fn ($c) => (optional($c->riskAssessment)->pending_risk_score ?? 0) * 100000 + abs(min(0, (float) $c->tarif_inacbg - (float) $c->tarif_rs)))
            ->take(15)
            ->values();

        return [
            'summary' => [
                'total_claims' => $claims->count(),
                'total_claim_value' => $totalClaimValue,
                'total_inacbg' => $totalInacbg,
                'total_rs' => $totalRs,
                'conservative_gain' => $conservativeGain,
                'moderate_gain' => $moderateGain,
                'potential_gain' => $potentialGain,
                'actual_pending_val' => $actualPendingVal,
                'rejected_val' => $rejectedVal,
                'high_risk_ai_val' => $highRiskAiVal,
                'fragmentation_val' => $fragmentationVal,
                'purification_risk_val' => $purificationRiskVal,
                'loss_deficit_val' => abs($lossDeficitVal),
                'total_risk_exposure' => $actualPendingVal + $rejectedVal + $highRiskAiVal,
            ],
            'rec_buckets' => $recBuckets,
            'top_opportunities' => $topOpportunityClaims,
            'top_risks' => $topRiskClaims,
        ];
    }

    /**
     * 2. Analisis Kinerja Keuangan, DPJP & Okupansi
     */
    public function getFinancialPerformanceAndOccupancy(Collection $claims, ?int $bedCapacityOverride = null): array
    {
        $bedCapacity = $bedCapacityOverride ?: max(1, (int) SystemSetting::getValue('hospital_bed_count', '100'));

        $totalInacbg = (float) $claims->sum('tarif_inacbg');
        $totalRs = (float) $claims->sum('tarif_rs');
        $netMargin = $totalInacbg - $totalRs;
        $crr = $totalRs > 0 ? round(($totalInacbg / $totalRs) * 100, 1) : 0.0;

        $profitClaims = $claims->filter(fn ($c) => ((float) $c->tarif_inacbg - (float) $c->tarif_rs) > 0);
        $lossClaims = $claims->filter(fn ($c) => ((float) $c->tarif_inacbg - (float) $c->tarif_rs) < 0);

        // Kinerja Keuangan per DPJP
        $dpjpPerformance = $claims->groupBy(fn ($c) => filled($c->dpjp_name) ? $c->dpjp_name : 'Tanpa DPJP')
            ->map(function (Collection $items, string $dpjp) {
                $inacbg = (float) $items->sum('tarif_inacbg');
                $rs = (float) $items->sum('tarif_rs');

                return [
                    'dpjp' => $dpjp,
                    'visits' => $items->count(),
                    'total_inacbg' => $inacbg,
                    'total_rs' => $rs,
                    'margin' => $inacbg - $rs,
                    'crr' => $rs > 0 ? round(($inacbg / $rs) * 100, 1) : 0.0,
                    'avg_los' => round((float) $items->avg('los_days'), 1),
                    'inpatient_days' => (int) $items->where('jenis_pelayanan', 'RI')->sum('los_days'),
                ];
            })->sortByDesc('total_inacbg')->values();

        // Okupansi / Utilisasi Rawat Inap
        $riClaims = $claims->where('jenis_pelayanan', 'RI');
        $totalInpatientDays = (int) $riClaims->sum('los_days');
        $minDate = $riClaims->min(fn ($c) => $c->admission_date ?? $c->service_date);
        $maxDate = $riClaims->max(fn ($c) => $c->discharge_date ?? $c->service_date);
        $periodDays = ($minDate && $maxDate) ? max(1, (int) $minDate->copy()->startOfDay()->diffInDays($maxDate->copy()->startOfDay()) + 1) : 30;
        $estimatedBor = round(($totalInpatientDays / ($bedCapacity * $periodDays)) * 100, 1);

        $occupancyByClass = $riClaims->groupBy(fn ($c) => $c->kelas_rawat ?: '-')
            ->map(function (Collection $items, string $kelas) use ($totalInpatientDays) {
                $days = (int) $items->sum('los_days');

                return [
                    'kelas' => "Kelas {$kelas}",
                    'visits' => $items->count(),
                    'inpatient_days' => $days,
                    'share_pct' => $totalInpatientDays > 0 ? round(($days / $totalInpatientDays) * 100, 1) : 0,
                    'avg_los' => round((float) $items->avg('los_days'), 1),
                    'total_inacbg' => (float) $items->sum('tarif_inacbg'),
                    'total_rs' => (float) $items->sum('tarif_rs'),
                ];
            })->sortByDesc('inpatient_days')->values();

        $monthlyPerformance = $claims->groupBy(fn ($c) => ($c->service_date ?? $c->admission_date ?? $c->created_at)->format('Y-m'))
            ->map(function (Collection $items, string $ym) {
                $inacbg = (float) $items->sum('tarif_inacbg');
                $rs = (float) $items->sum('tarif_rs');

                return [
                    'ym' => $ym,
                    'visits' => $items->count(),
                    'total_inacbg' => $inacbg,
                    'total_rs' => $rs,
                    'margin' => $inacbg - $rs,
                    'crr' => $rs > 0 ? round(($inacbg / $rs) * 100, 1) : 0,
                ];
            })->sortBy('ym')->values();

        return [
            'summary' => [
                'total_inacbg' => $totalInacbg,
                'total_rs' => $totalRs,
                'net_margin' => $netMargin,
                'crr' => $crr,
                'profit_count' => $profitClaims->count(),
                'loss_count' => $lossClaims->count(),
                'bed_capacity' => $bedCapacity,
                'period_days' => $periodDays,
                'total_inpatient_days' => $totalInpatientDays,
                'ri_visits' => $riClaims->count(),
                'alos' => $riClaims->count() > 0 ? round($totalInpatientDays / $riClaims->count(), 1) : 0,
                'estimated_bor' => $estimatedBor,
            ],
            'dpjp_performance' => $dpjpPerformance,
            'occupancy_by_class' => $occupancyByClass,
            'monthly_performance' => $monthlyPerformance,
        ];
    }

    /**
     * 3. Analisis Pola LOS
     */
    public function getLosPatterns(Collection $claims): array
    {
        $riClaims = $claims->where('jenis_pelayanan', 'RI')->values();

        $buckets = [
            '1 Hari' => fn ($c) => (int) $c->los_days <= 1,
            '2–3 Hari' => fn ($c) => (int) $c->los_days >= 2 && (int) $c->los_days <= 3,
            '4–7 Hari' => fn ($c) => (int) $c->los_days >= 4 && (int) $c->los_days <= 7,
            '8–14 Hari' => fn ($c) => (int) $c->los_days >= 8 && (int) $c->los_days <= 14,
            '> 14 Hari' => fn ($c) => (int) $c->los_days > 14,
        ];

        $losBuckets = [];
        foreach ($buckets as $label => $fn) {
            $subset = $riClaims->filter($fn);
            $inacbg = (float) $subset->sum('tarif_inacbg');
            $rs = (float) $subset->sum('tarif_rs');
            $losBuckets[] = [
                'bucket' => $label,
                'count' => $subset->count(),
                'total_inacbg' => $inacbg,
                'total_rs' => $rs,
                'margin' => $inacbg - $rs,
                'crr' => $rs > 0 ? round(($inacbg / $rs) * 100, 1) : 0,
            ];
        }

        $bySeverity = $riClaims->groupBy('severity_level')->map(function (Collection $items, $sev) {
            $inacbg = (float) $items->sum('tarif_inacbg');
            $rs = (float) $items->sum('tarif_rs');

            return [
                'severity' => "Level {$sev}",
                'count' => $items->count(),
                'avg_los' => round((float) $items->avg('los_days'), 1),
                'min_los' => (int) $items->min('los_days'),
                'max_los' => (int) $items->max('los_days'),
                'total_inacbg' => $inacbg,
                'total_rs' => $rs,
                'margin' => $inacbg - $rs,
            ];
        })->sortKeys()->values();

        $byCmg = $riClaims->groupBy(fn ($c) => filled($c->inacbg_code) ? substr((string) $c->inacbg_code, 0, 1) : '-')
            ->map(function (Collection $items, string $cmg) {
                return [
                    'cmg' => $cmg,
                    'count' => $items->count(),
                    'total_days' => (int) $items->sum('los_days'),
                    'avg_los' => round((float) $items->avg('los_days'), 1),
                    'max_los' => (int) $items->max('los_days'),
                ];
            })->sortByDesc('total_days')->values();

        return [
            'summary' => [
                'ri_count' => $riClaims->count(),
                'total_days' => (int) $riClaims->sum('los_days'),
                'alos' => round((float) ($riClaims->avg('los_days') ?? 0), 1),
                'max_los' => (int) ($riClaims->max('los_days') ?? 0),
                'gt_7_count' => $riClaims->filter(fn ($c) => (int) $c->los_days > 7)->count(),
            ],
            'los_buckets' => $losBuckets,
            'by_severity' => $bySeverity,
            'by_cmg' => $byCmg,
        ];
    }

    /**
     * 4. Analisis Pola Diagnosis & Prosedur
     */
    public function getDiagnosisAndProcedurePatterns(Collection $claims): array
    {
        $topDiagnoses = $claims->groupBy(fn ($c) => filled($c->primary_icd10) ? strtoupper((string) $c->primary_icd10) : 'KOSONG')
            ->map(function (Collection $items, string $code) {
                $inacbg = (float) $items->sum('tarif_inacbg');
                $rs = (float) $items->sum('tarif_rs');

                return [
                    'code' => $code,
                    'desc' => $items->first()->primary_icd10_desc ?: '-',
                    'count' => $items->count(),
                    'avg_los' => round((float) $items->avg('los_days'), 1),
                    'total_inacbg' => $inacbg,
                    'total_rs' => $rs,
                    'margin' => $inacbg - $rs,
                ];
            })->sortByDesc('count')->take(20)->values();

        $topSecondary = $claims->flatMap(fn ($c) => $c->secondary_icd10_list ?? [])
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(15)
            ->map(fn ($count, $code) => ['code' => $code, 'count' => $count])
            ->values();

        $procMap = [];
        foreach ($claims as $claim) {
            foreach (array_unique($claim->icd9cm_list ?? []) as $proc) {
                $code = strtoupper(trim((string) $proc));
                if ($code === '') {
                    continue;
                }
                if (! isset($procMap[$code])) {
                    $procMap[$code] = ['code' => $code, 'count' => 0, 'total_inacbg' => 0.0, 'total_rs' => 0.0];
                }
                $procMap[$code]['count']++;
                $procMap[$code]['total_inacbg'] += (float) $claim->tarif_inacbg;
                $procMap[$code]['total_rs'] += (float) $claim->tarif_rs;
            }
        }
        $topProcedures = collect($procMap)->sortByDesc('count')->take(15)->values();

        return [
            'summary' => [
                'unique_primary_dx' => $claims->pluck('primary_icd10')->filter()->unique()->count(),
                'unique_procedures' => count($procMap),
                'top_dx_code' => $topDiagnoses->first()['code'] ?? '-',
                'top_dx_count' => $topDiagnoses->first()['count'] ?? 0,
            ],
            'top_diagnoses' => $topDiagnoses,
            'top_secondary' => $topSecondary,
            'top_procedures' => $topProcedures,
        ];
    }
}
