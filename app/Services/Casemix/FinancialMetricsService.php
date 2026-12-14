<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use Illuminate\Support\Collection;

class FinancialMetricsService
{
    public const BILLING_LABELS = [
        'room_amt' => 'Kamar / Akomodasi',
        'intensive_amt' => 'Rawat Intensif (ICU)',
        'nursing_amt' => 'Keperawatan',
        'expert_amt' => 'Tenaga Ahli / Jasa Medis',
        'consul_amt' => 'Konsultasi',
        'surgical_amt' => 'Prosedur Bedah',
        'procedure_amt' => 'Prosedur Non-Bedah',
        'drug_amt' => 'Obat Reguler',
        'drug_chronic_amt' => 'Obat Kronis',
        'drug_chemo_amt' => 'Obat Kemoterapi',
        'laboratory_amt' => 'Laboratorium',
        'radiology_amt' => 'Radiologi',
        'ancillary_amt' => 'Penunjang Medis',
        'blood_amt' => 'Pelayanan Darah',
        'rehab_amt' => 'Rehabilitasi Medik',
        'consumable_amt' => 'BMHP (Bahan Habis Pakai)',
        'device_amt' => 'Alat Kesehatan',
        'device_rent_amt' => 'Sewa Alat',
    ];

    /**
     * Muat dan perkaya seluruh klaim aktif sesuai filter opsional.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getEnrichedClaims(array $filters = []): Collection
    {
        $query = CasemixClaim::with(['financialAnalysis', 'grouping', 'recommendations']);

        if (! empty($filters['jenis_pelayanan'])) {
            $query->where('jenis_pelayanan', $filters['jenis_pelayanan']);
        }
        if (! empty($filters['dpjp_name'])) {
            if ($filters['dpjp_name'] === '__EMPTY__') {
                $query->where(fn ($q) => $q->whereNull('dpjp_name')->orWhere('dpjp_name', ''));
            } else {
                $query->where('dpjp_name', $filters['dpjp_name']);
            }
        }
        if (! empty($filters['search'])) {
            $s = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($s) {
                $q->where('no_sep', 'like', $s)
                    ->orWhere('inacbg_code', 'like', $s)
                    ->orWhere('primary_icd10', 'like', $s)
                    ->orWhere('dpjp_name', 'like', $s)
                    ->orWhere('poli_name', 'like', $s);
            });
        }

        return $query->get()->map(fn (CasemixClaim $claim) => $this->enrichClaim($claim));
    }

    public function enrichClaim(CasemixClaim $claim): array
    {
        $ctx = $claim->extractTxtContext();
        $raw = $ctx['raw_record'];
        $c2Json = $ctx['c2'];

        $tarifInacbg = (float) $claim->tarif_inacbg;
        $tarifRs = (float) $claim->tarif_rs;
        $claimValue = (float) $claim->claim_value > 0 ? (float) $claim->claim_value : $tarifInacbg;
        $totalTarifEklaim = isset($raw['TOTAL_TARIF']) && is_numeric($raw['TOTAL_TARIF'])
            ? (float) $raw['TOTAL_TARIF']
            : $tarifInacbg;

        $topUpActual = $ctx['top_up'];
        $topUpActualTotal = array_sum($topUpActual);

        $billingGroup = [];
        foreach (self::BILLING_LABELS as $key => $label) {
            $billingGroup[$key] = (float) ($ctx['billing_group'][$key] ?? 0);
        }

        $selisihBiaya = $ctx['selisih_biaya'];
        $naikKelasLabel = trim((string) ($selisihBiaya['naik_kelas'] ?? ''));
        $naikKelasNominal = (float) ($selisihBiaya['nilai'] ?? 0);
        $tarifPoliEks = (float) ($raw['TARIF_POLI_EKS'] ?? 0);
        $isNaikKelas = $naikKelasLabel !== ''
            || $naikKelasNominal > 0
            || $tarifPoliEks > 0
            || strtoupper((string) $claim->kelas_rawat) === 'VIP';

        $idrgTariff = isset($c2Json['idrg']['total_tarif']) && is_numeric($c2Json['idrg']['total_tarif'])
            ? (float) $c2Json['idrg']['total_tarif']
            : null;
        $idrgCode = $c2Json['idrg']['drg_code'] ?? null;

        $fin = $claim->financialAnalysis;
        $potentialTopUpOpt = (float) (optional($fin)->potential_after_verification ?? 0);
        $conservativeOpt = (float) (optional($fin)->conservative_optimization ?? 0);
        $moderateOpt = (float) (optional($fin)->moderate_optimization ?? 0);

        $selisihKlaim = $tarifInacbg - $tarifRs;
        $patientKey = $claim->no_peserta_hash ?: ($claim->patient_nik_hash ?: ($claim->patient_mrn_hash ?: 'SEP:'.$claim->no_sep));

        $costRatio = $tarifInacbg > 0 ? round($tarifRs / $tarifInacbg, 2) : 0.0;
        $isCostOutlier = $tarifInacbg > 0 && $tarifRs > 0 && ($costRatio >= 1.5 || ($tarifRs - $tarifInacbg) >= 5000000);
        $isLosOutlier = $claim->jenis_pelayanan === 'RI' && (int) $claim->los_days >= 14;

        return [
            'claim' => $claim,
            'patient_key' => $patientKey,
            'dpjp' => filled($claim->dpjp_name) ? $claim->dpjp_name : 'Tanpa DPJP',
            'poli' => filled($claim->poli_name) ? $claim->poli_name : '-',
            'jenis_pelayanan' => $claim->jenis_pelayanan ?: 'LAINNYA',
            'inacbg_code' => $claim->inacbg_code ?: 'UNGROUPED',
            'inacbg_desc' => $claim->inacbg_desc ?: '-',
            'tarif_inacbg' => $tarifInacbg,
            'total_tarif_eklaim' => $totalTarifEklaim,
            'tarif_rs' => $tarifRs,
            'claim_value' => $claimValue,
            'selisih_klaim' => $selisihKlaim,
            'topup_actual' => $topUpActual,
            'topup_actual_total' => $topUpActualTotal,
            'potential_topup_opt' => $potentialTopUpOpt,
            'conservative_opt' => $conservativeOpt,
            'moderate_opt' => $moderateOpt,
            'after_opt_moderate' => $claimValue + $moderateOpt,
            'after_opt_potential' => $claimValue + $potentialTopUpOpt,
            'billing_group' => $billingGroup,
            'is_naik_kelas' => $isNaikKelas,
            'naik_kelas_label' => $naikKelasLabel !== '' ? $naikKelasLabel : ($tarifPoliEks > 0 ? 'Poli Eksekutif' : (strtoupper((string) $claim->kelas_rawat) === 'VIP' ? 'VIP' : '-')),
            'naik_kelas_nominal' => $naikKelasNominal > 0 ? $naikKelasNominal : $tarifPoliEks,
            'idrg_tariff' => $idrgTariff,
            'idrg_code' => $idrgCode,
            'cost_ratio' => $costRatio,
            'is_cost_outlier' => $isCostOutlier,
            'is_los_outlier' => $isLosOutlier,
        ];
    }

    /**
     * 1. Metrik Tarif per DPJP
     */
    public function getDpjpMetrics(Collection $enriched): Collection
    {
        return $enriched->groupBy('dpjp')->map(function (Collection $items, string $dpjp) {
            $visits = $items->count();
            $uniquePatients = $items->pluck('patient_key')->unique()->count();
            $totalInacbg = (float) $items->sum('tarif_inacbg');
            $totalRs = (float) $items->sum('tarif_rs');
            $totalDiff = $totalInacbg - $totalRs;
            $potentialTopUp = (float) $items->sum('potential_topup_opt');

            return [
                'dpjp' => $dpjp,
                'ri_count' => $items->where('jenis_pelayanan', 'RI')->count(),
                'rj_count' => $items->where('jenis_pelayanan', 'RJ')->count(),
                'visits' => $visits,
                'unique_patients' => $uniquePatients,
                'total_inacbg' => $totalInacbg,
                'total_rs' => $totalRs,
                'avg_inacbg' => $visits > 0 ? round($totalInacbg / $visits, 0) : 0,
                'avg_rs' => $visits > 0 ? round($totalRs / $visits, 0) : 0,
                'selisih_klaim' => $totalDiff,
                'profit_count' => $items->filter(fn ($i) => $i['selisih_klaim'] > 0)->count(),
                'loss_count' => $items->filter(fn ($i) => $i['selisih_klaim'] < 0)->count(),
                'potential_topup' => $potentialTopUp,
                'avg_los' => round((float) $items->avg(fn ($i) => $i['claim']->los_days), 1),
            ];
        })->sortByDesc('total_inacbg')->values();
    }

    /**
     * 2. Metrik ARPP & ARPV (Average Revenue Per Patient & Per Visit)
     */
    public function getArppArpvMetrics(Collection $enriched): array
    {
        $calcBucket = function (Collection $items): array {
            $visits = $items->count();
            $patients = $items->pluck('patient_key')->unique()->count();
            $revenue = (float) $items->sum('claim_value');
            $tarifRs = (float) $items->sum('tarif_rs');

            return [
                'visits' => $visits,
                'patients' => $patients,
                'total_revenue' => $revenue,
                'total_tarif_rs' => $tarifRs,
                'arpp' => $patients > 0 ? round($revenue / $patients, 0) : 0,
                'arpv' => $visits > 0 ? round($revenue / $visits, 0) : 0,
                'avg_cost_per_visit' => $visits > 0 ? round($tarifRs / $visits, 0) : 0,
                'margin_per_visit' => $visits > 0 ? round(($revenue - $tarifRs) / $visits, 0) : 0,
                'visit_per_patient' => $patients > 0 ? round($visits / $patients, 2) : 0,
            ];
        };

        $byPoli = $enriched->groupBy('poli')->map(function (Collection $items, string $poli) use ($calcBucket) {
            return array_merge(['poli' => $poli], $calcBucket($items));
        })->sortByDesc('total_revenue')->values();

        $byDpjp = $enriched->groupBy('dpjp')->map(function (Collection $items, string $dpjp) use ($calcBucket) {
            return array_merge(['dpjp' => $dpjp], $calcBucket($items));
        })->sortByDesc('arpp')->values();

        return [
            'overall' => $calcBucket($enriched),
            'ri' => $calcBucket($enriched->where('jenis_pelayanan', 'RI')),
            'rj' => $calcBucket($enriched->where('jenis_pelayanan', 'RJ')),
            'by_poli' => $byPoli,
            'by_dpjp' => $byDpjp,
        ];
    }

    /**
     * 3. Metrik Kunjungan & Biaya per INA-CBG (Rajal / Ranap)
     */
    public function getInacbgCostMetrics(Collection $enriched): array
    {
        $groupInacbg = function (Collection $items): Collection {
            return $items->groupBy('inacbg_code')->map(function (Collection $rows, string $code) {
                $visits = $rows->count();
                $totalInacbg = (float) $rows->sum('tarif_inacbg');
                $totalRs = (float) $rows->sum('tarif_rs');

                return [
                    'inacbg_code' => $code,
                    'inacbg_desc' => $rows->first()['inacbg_desc'] ?? '-',
                    'jenis_pelayanan' => $rows->first()['jenis_pelayanan'],
                    'visits' => $visits,
                    'unique_patients' => $rows->pluck('patient_key')->unique()->count(),
                    'avg_los' => round((float) $rows->avg(fn ($r) => $r['claim']->los_days), 1),
                    'total_inacbg' => $totalInacbg,
                    'total_rs' => $totalRs,
                    'avg_inacbg' => $visits > 0 ? round($totalInacbg / $visits, 0) : 0,
                    'avg_rs' => $visits > 0 ? round($totalRs / $visits, 0) : 0,
                    'selisih' => $totalInacbg - $totalRs,
                    'outlier_count' => $rows->filter(fn ($r) => $r['is_cost_outlier'] || $r['is_los_outlier'])->count(),
                ];
            })->sortByDesc('total_inacbg')->values();
        };

        $riItems = $enriched->where('jenis_pelayanan', 'RI');
        $rjItems = $enriched->where('jenis_pelayanan', 'RJ');

        return [
            'all' => $groupInacbg($enriched),
            'ri' => $groupInacbg($riItems),
            'rj' => $groupInacbg($rjItems),
            'summary' => [
                'ri_visits' => $riItems->count(),
                'ri_inacbg' => (float) $riItems->sum('tarif_inacbg'),
                'ri_rs' => (float) $riItems->sum('tarif_rs'),
                'rj_visits' => $rjItems->count(),
                'rj_inacbg' => (float) $rjItems->sum('tarif_inacbg'),
                'rj_rs' => (float) $rjItems->sum('tarif_rs'),
            ],
        ];
    }

    /**
     * 4. Metrik Komponen Biaya, Potensi Top Up, Outlier, Naik Kelas, Selisih Klaim & Sanding Sebelum–Sesudah
     */
    public function getTopUpAndDeepMetrics(Collection $enriched): array
    {
        // Komponen biaya billing_group
        $componentTotals = [];
        $totalBillingCaptured = 0.0;
        foreach (self::BILLING_LABELS as $key => $label) {
            $sum = (float) $enriched->sum(fn ($i) => $i['billing_group'][$key] ?? 0);
            $componentTotals[] = [
                'key' => $key,
                'label' => $label,
                'amount' => $sum,
            ];
            $totalBillingCaptured += $sum;
        }
        usort($componentTotals, fn ($a, $b) => $b['amount'] <=> $a['amount']);

        // Potensi Top Up (Special CMG + Optimalisasi Legal)
        $topUpRows = $enriched->filter(fn ($i) => $i['potential_topup_opt'] > 0 || $i['topup_actual_total'] > 0)
            ->sortByDesc(fn ($i) => $i['potential_topup_opt'] + $i['topup_actual_total'])
            ->values();

        // Outlier
        $outliers = $enriched->filter(fn ($i) => $i['is_cost_outlier'] || $i['is_los_outlier'])
            ->sortBy('selisih_klaim')
            ->values();

        // Naik Kelas
        $naikKelasRows = $enriched->filter(fn ($i) => $i['is_naik_kelas'])->values();

        // Sanding Sebelum–Sesudah
        $totalBeforeClaim = (float) $enriched->sum('claim_value');
        $totalTarifRs = (float) $enriched->sum('tarif_rs');
        $totalConservativeGain = (float) $enriched->sum('conservative_opt');
        $totalModerateGain = (float) $enriched->sum('moderate_opt');
        $totalPotentialGain = (float) $enriched->sum('potential_topup_opt');

        $idrgItems = $enriched->filter(fn ($i) => $i['idrg_tariff'] !== null);
        $totalInacbgForIdrg = (float) $idrgItems->sum('tarif_inacbg');
        $totalIdrgTariff = (float) $idrgItems->sum('idrg_tariff');

        return [
            'component_totals' => $componentTotals,
            'total_billing_captured' => $totalBillingCaptured,
            'topup_summary' => [
                'actual_sp_sr_si_sd' => (float) $enriched->sum('topup_actual_total'),
                'potential_legal_opt' => $totalPotentialGain,
                'moderate_legal_opt' => $totalModerateGain,
                'conservative_legal_opt' => $totalConservativeGain,
                'cases_count' => $topUpRows->count(),
            ],
            'topup_rows' => $topUpRows->take(50),
            'outliers' => $outliers,
            'outlier_summary' => [
                'total' => $outliers->count(),
                'cost_outliers' => $enriched->filter(fn ($i) => $i['is_cost_outlier'])->count(),
                'los_outliers' => $enriched->filter(fn ($i) => $i['is_los_outlier'])->count(),
                'total_deficit' => (float) $outliers->sum('selisih_klaim'),
            ],
            'naik_kelas_rows' => $naikKelasRows,
            'naik_kelas_summary' => [
                'count' => $naikKelasRows->count(),
                'total_selisih_naik_kelas' => (float) $naikKelasRows->sum('naik_kelas_nominal'),
            ],
            'sanding' => [
                'total_claims' => $enriched->count(),
                'total_tarif_rs' => $totalTarifRs,
                'before_claim' => $totalBeforeClaim,
                'before_gap' => $totalBeforeClaim - $totalTarifRs,
                'after_conservative' => $totalBeforeClaim + $totalConservativeGain,
                'after_conservative_gap' => ($totalBeforeClaim + $totalConservativeGain) - $totalTarifRs,
                'after_moderate' => $totalBeforeClaim + $totalModerateGain,
                'after_moderate_gap' => ($totalBeforeClaim + $totalModerateGain) - $totalTarifRs,
                'after_potential' => $totalBeforeClaim + $totalPotentialGain,
                'after_potential_gap' => ($totalBeforeClaim + $totalPotentialGain) - $totalTarifRs,
                'idrg_count' => $idrgItems->count(),
                'idrg_inacbg_total' => $totalInacbgForIdrg,
                'idrg_total' => $totalIdrgTariff,
                'idrg_diff' => $totalIdrgTariff - $totalInacbgForIdrg,
            ],
        ];
    }

    protected function extractC2Json(string $c2): array
    {
        $pos = strpos($c2, '{');
        if ($pos === false) {
            return [];
        }
        $decoded = json_decode(substr($c2, $pos), true);

        return is_array($decoded) ? $decoded : [];
    }
}
