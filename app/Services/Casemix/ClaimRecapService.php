<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use App\Models\CasemixImport;
use App\Models\ClaimPurification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClaimRecapService
{
    public const CMG_LABELS = [
        'A' => 'A — Infeksi & Parasit',
        'B' => 'B — Hepatobilier & Pankreas',
        'C' => 'C — Mieloproliferatif & Neoplasma',
        'D' => 'D — Darah & Organ Pembentuk Darah',
        'E' => 'E — Endokrin, Nutrisi & Metabolik',
        'F' => 'F — Kesehatan Jiwa & Perilaku',
        'G' => 'G — Sistem Saraf',
        'H' => 'H — Mata & Adneksa',
        'I' => 'I — Sistem Kardiovaskular',
        'J' => 'J — Sistem Pernapasan',
        'K' => 'K — Sistem Pencernaan',
        'L' => 'L — Kulit & Jaringan Subkutan',
        'M' => 'M — Muskuloskeletal & Jaringan Ikat',
        'N' => 'N — Sistem Ginjal & Saluran Kemih',
        'O' => 'O — Persalinan & Kehamilan',
        'P' => 'P — Perinatal',
        'Q' => 'Q — Rawat Jalan / Layanan Lainnya',
    ];

    /**
     * 1. Ringkasan Data & Tren Multi-Bulan
     */
    public function getSummaryAndTrends(array $filters = []): array
    {
        $base = $this->filteredQuery($filters);
        $activeImport = CasemixImport::where('status', 'analyzed')->latest()->first();

        $totalClaims = (clone $base)->count();
        $totalInacbg = (float) (clone $base)->sum('tarif_inacbg');
        $totalRs = (float) (clone $base)->sum('tarif_rs');
        $totalClaimValue = (float) (clone $base)->sum('claim_value');
        $avgLos = round((float) ((clone $base)->avg('los_days') ?? 0), 1);

        $uniquePatients = (clone $base)
            ->selectRaw("COUNT(DISTINCT COALESCE(NULLIF(no_peserta_hash, ''), NULLIF(patient_nik_hash, ''), NULLIF(patient_mrn_hash, ''), no_sep)) as cnt")
            ->value('cnt') ?? 0;

        $byService = (clone $base)
            ->select('jenis_pelayanan', DB::raw('COUNT(*) as total'), DB::raw('SUM(tarif_inacbg) as total_inacbg'), DB::raw('SUM(tarif_rs) as total_rs'))
            ->groupBy('jenis_pelayanan')
            ->get()
            ->keyBy('jenis_pelayanan');

        $byClass = (clone $base)
            ->select('kelas_rawat', DB::raw('COUNT(*) as total'), DB::raw('SUM(tarif_inacbg) as total_inacbg'))
            ->groupBy('kelas_rawat')
            ->orderBy('kelas_rawat')
            ->get();

        $byStatus = (clone $base)
            ->select('claim_status', DB::raw('COUNT(*) as total'), DB::raw('SUM(claim_value) as total_value'))
            ->groupBy('claim_status')
            ->get();

        $monthlyTrend = (clone $base)
            ->select(
                DB::raw("DATE_FORMAT(COALESCE(service_date, admission_date, created_at), '%Y-%m') as ym"),
                DB::raw('COUNT(*) as visits'),
                DB::raw("SUM(CASE WHEN jenis_pelayanan = 'RI' THEN 1 ELSE 0 END) as ri_visits"),
                DB::raw("SUM(CASE WHEN jenis_pelayanan = 'RJ' THEN 1 ELSE 0 END) as rj_visits"),
                DB::raw('SUM(tarif_inacbg) as total_inacbg'),
                DB::raw('SUM(tarif_rs) as total_rs')
            )
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        $purificationCounts = ClaimPurification::select('purification_status', DB::raw('COUNT(*) as total'))
            ->groupBy('purification_status')
            ->pluck('total', 'purification_status')
            ->all();

        return [
            'active_import' => $activeImport,
            'overview' => [
                'total_claims' => $totalClaims,
                'unique_patients' => (int) $uniquePatients,
                'total_inacbg' => $totalInacbg,
                'total_rs' => $totalRs,
                'total_claim_value' => $totalClaimValue,
                'net_diff' => $totalInacbg - $totalRs,
                'avg_los' => $avgLos,
                'ri_count' => (int) ($byService->get('RI')->total ?? 0),
                'rj_count' => (int) ($byService->get('RJ')->total ?? 0),
            ],
            'by_class' => $byClass,
            'by_status' => $byStatus,
            'monthly_trend' => $monthlyTrend,
            'purification_counts' => $purificationCounts,
        ];
    }

    /**
     * 2. Pasien per Kasus CMG
     */
    public function getCmgPatientBreakdown(array $filters = []): array
    {
        $claims = $this->filteredQuery($filters)->get();

        $grouped = $claims->groupBy(function (CasemixClaim $c) {
            return filled($c->inacbg_code) ? strtoupper(substr((string) $c->inacbg_code, 0, 1)) : 'UNGROUPED';
        })->map(function (Collection $items, string $cmg) {
            $visits = $items->count();
            $patients = $items->map(fn ($c) => $c->no_peserta_hash ?: ($c->patient_nik_hash ?: ($c->patient_mrn_hash ?: $c->no_sep)))->unique()->count();
            $totalInacbg = (float) $items->sum('tarif_inacbg');
            $totalRs = (float) $items->sum('tarif_rs');

            return [
                'cmg_code' => $cmg,
                'cmg_label' => self::CMG_LABELS[$cmg] ?? ($cmg === 'UNGROUPED' ? 'Belum Ter-Grouping' : "CMG {$cmg}"),
                'patients' => $patients,
                'visits' => $visits,
                'ri_count' => $items->where('jenis_pelayanan', 'RI')->count(),
                'rj_count' => $items->where('jenis_pelayanan', 'RJ')->count(),
                'avg_los' => round((float) $items->avg('los_days'), 1),
                'total_inacbg' => $totalInacbg,
                'total_rs' => $totalRs,
                'selisih' => $totalInacbg - $totalRs,
                'top_inacbg' => $items->pluck('inacbg_code')->filter()->countBy()->sortDesc()->keys()->take(3)->implode(', '),
            ];
        })->sortByDesc('visits')->values();

        return [
            'rows' => $grouped,
            'summary' => [
                'total_cmg_groups' => $grouped->count(),
                'total_patients' => $claims->map(fn ($c) => $c->no_peserta_hash ?: ($c->patient_nik_hash ?: ($c->patient_mrn_hash ?: $c->no_sep)))->unique()->count(),
                'total_visits' => $claims->count(),
                'top_cmg' => $grouped->first(),
            ],
        ];
    }

    /**
     * 3. Rekap Pengajuan Klaim (Alkes, Ambulance, Darah, Obat)
     */
    public function getResourceSubmissionsRecap(array $filters = []): array
    {
        $claims = $this->filteredQuery($filters)->get();

        $totals = [
            'alkes_amt' => 0.0,
            'alkes_cases' => 0,
            'ambulance_amt' => 0.0,
            'ambulance_cases' => 0,
            'blood_amt' => 0.0,
            'blood_cases' => 0,
            'blood_bags' => 0,
            'drug_amt' => 0.0,
            'drug_cases' => 0,
            'drug_regular_amt' => 0.0,
            'drug_chronic_amt' => 0.0,
            'drug_chemo_amt' => 0.0,
        ];

        $detailRows = collect();
        $monthlyResources = [];

        foreach ($claims as $claim) {
            $ctx = $claim->extractTxtContext();
            $raw = $ctx['raw_record'];
            $c2 = $ctx['c2'];
            $bg = $ctx['billing_group'];

            $alkesAmt = (float) ($bg['device_amt'] ?? 0) + (float) ($bg['consumable_amt'] ?? 0) + (float) ($bg['device_rent_amt'] ?? 0);
            $bloodAmt = (float) ($bg['blood_amt'] ?? 0);
            $bloodBags = (int) $ctx['kantong_darah'];

            $drugReg = (float) ($bg['drug_amt'] ?? 0);
            $drugChron = (float) ($bg['drug_chronic_amt'] ?? 0);
            $drugChemo = (float) ($bg['drug_chemo_amt'] ?? 0);
            $drugAmt = $drugReg + $drugChron + $drugChemo;

            // Cek komponen ambulans dari field khusus TXT / C2 JSON atau indikasi rujukan + ancillary
            $ambulanceAmt = (float) $ctx['ambulance_amt'];
            $hasAmbulanceFlag = $ambulanceAmt > 0
                || str_contains(strtolower((string) $claim->discharge_status), 'rujuk')
                || str_contains(strtolower((string) ($raw['CARA_MASUK'] ?? $c2['cara_masuk'] ?? '')), 'ambulans');

            if ($alkesAmt > 0) {
                $totals['alkes_amt'] += $alkesAmt;
                $totals['alkes_cases']++;
            }
            if ($hasAmbulanceFlag) {
                $totals['ambulance_amt'] += $ambulanceAmt;
                $totals['ambulance_cases']++;
            }
            if ($bloodAmt > 0 || $bloodBags > 0) {
                $totals['blood_amt'] += $bloodAmt;
                $totals['blood_bags'] += $bloodBags;
                $totals['blood_cases']++;
            }
            if ($drugAmt > 0) {
                $totals['drug_amt'] += $drugAmt;
                $totals['drug_regular_amt'] += $drugReg;
                $totals['drug_chronic_amt'] += $drugChron;
                $totals['drug_chemo_amt'] += $drugChemo;
                $totals['drug_cases']++;
            }

            $ym = ($claim->service_date ?? $claim->admission_date ?? $claim->created_at)->format('Y-m');
            if (! isset($monthlyResources[$ym])) {
                $monthlyResources[$ym] = ['ym' => $ym, 'alkes' => 0.0, 'ambulance' => 0.0, 'blood' => 0.0, 'drug' => 0.0];
            }
            $monthlyResources[$ym]['alkes'] += $alkesAmt;
            $monthlyResources[$ym]['ambulance'] += $ambulanceAmt;
            $monthlyResources[$ym]['blood'] += $bloodAmt;
            $monthlyResources[$ym]['drug'] += $drugAmt;

            if ($alkesAmt > 0 || $hasAmbulanceFlag || $bloodAmt > 0 || $bloodBags > 0 || $drugAmt > 0) {
                $detailRows->push([
                    'claim' => $claim,
                    'alkes_amt' => $alkesAmt,
                    'ambulance_amt' => $ambulanceAmt,
                    'ambulance_flag' => $hasAmbulanceFlag,
                    'blood_amt' => $bloodAmt,
                    'blood_bags' => $bloodBags,
                    'drug_amt' => $drugAmt,
                    'drug_chronic_chemo' => $drugChron + $drugChemo,
                    'total_resource_amt' => $alkesAmt + $ambulanceAmt + $bloodAmt + $drugAmt,
                ]);
            }
        }

        ksort($monthlyResources);

        return [
            'totals' => $totals,
            'monthly_resources' => array_values($monthlyResources),
            'rows' => $detailRows->sortByDesc('total_resource_amt')->values(),
        ];
    }

    /**
     * 4. Jelajah Data Klaim Interaktif
     */
    public function exploreClaims(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        $query = $this->filteredQuery($filters)
            ->with(['riskAssessment', 'financialAnalysis', 'purification']);

        if (! empty($filters['kelas_rawat'])) {
            $query->where('kelas_rawat', $filters['kelas_rawat']);
        }
        if ($filters['severity_level'] !== '' && $filters['severity_level'] !== null) {
            $query->where('severity_level', (int) $filters['severity_level']);
        }
        if (! empty($filters['cmg_code'])) {
            $query->where('inacbg_code', 'like', strtoupper($filters['cmg_code']).'%');
        }
        if (! empty($filters['claim_status'])) {
            $query->where('claim_status', $filters['claim_status']);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('service_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('service_date', '<=', $filters['date_to']);
        }

        return $query->orderByDesc('service_date')->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    protected function filteredQuery(array $filters = [])
    {
        $query = CasemixClaim::query();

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
                    ->orWhere('no_peserta_masked', 'like', $s)
                    ->orWhere('patient_mrn_masked', 'like', $s)
                    ->orWhere('patient_name_search', 'like', mb_strtolower($s))
                    ->orWhere('primary_icd10', 'like', $s)
                    ->orWhere('inacbg_code', 'like', $s)
                    ->orWhere('dpjp_name', 'like', $s)
                    ->orWhere('poli_name', 'like', $s);
            });
        }

        return $query;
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
