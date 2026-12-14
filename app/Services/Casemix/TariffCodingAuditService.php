<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use Illuminate\Support\Collection;

class TariffCodingAuditService
{
    public function getEnrichedClaims(array $filters = []): Collection
    {
        $query = CasemixClaim::with(['grouping', 'financialAnalysis']);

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

        return $query->orderByDesc('service_date')->orderByDesc('id')->get()
            ->map(fn (CasemixClaim $claim) => $this->extractContext($claim));
    }

    /**
     * 1. Audit Koding ICD-10 (Kode Gabung, Urutan, Excludes)
     */
    public function auditIcd10(Collection $enriched): array
    {
        $cases = collect();
        $counts = [
            'kode_gabung' => 0,
            'urutan_diagnosis' => 0,
            'excludes' => 0,
            'sesuai' => 0,
        ];

        $asteriskPrefixes = ['G63.2', 'G59.0', 'G73.0', 'G99.0', 'H36.0', 'N08.3', 'I79.2', 'M14.', 'M07.', 'J17.'];
        $symptomOrZPrefixes = ['R50', 'R10', 'R05', 'R51', 'R52', 'R55', 'Z09', 'Z48', 'Y95', 'B95', 'B96', 'B97'];
        $minorComorbidPrefixes = ['I10', 'E11.9', 'E78.', 'K30', 'D64.9'];
        $majorAcutePrefixes = ['I63', 'I61', 'I21', 'J18', 'J96', 'A41', 'N17', 'K35'];

        foreach ($enriched as $ctx) {
            /** @var CasemixClaim $claim */
            $claim = $ctx['claim'];
            $primary = $ctx['primary_icd10'];
            $secondary = $ctx['secondary_icd10'];
            $all = $ctx['all_icd10'];

            $findings = [];
            $hasCombo = false;
            $hasSequence = false;
            $hasExcludes = false;

            // A. Cek Kode Gabung (Combination Codes)
            if ($this->hasPrefix($all, ['I10']) && $this->hasPrefix($all, ['N18']) && $this->hasPrefix($all, ['I50'])) {
                $hasCombo = true;
                $findings[] = ['type' => 'Kode Gabung', 'msg' => 'Kombinasi Hipertensi (I10) + Gagal Jantung (I50.x) + PGK (N18.x) seharusnya dikode gabung ke I13.x (Hypertensive heart & chronic kidney disease).'];
            } elseif ($this->hasPrefix($all, ['I10']) && $this->hasPrefix($all, ['N18'])) {
                $hasCombo = true;
                $findings[] = ['type' => 'Kode Gabung', 'msg' => 'Kombinasi Hipertensi (I10) + PGK (N18.x) dapat menggunakan kode gabung I12.x (Hypertensive chronic kidney disease).'];
            } elseif ($this->hasPrefix($all, ['I10']) && $this->hasPrefix($all, ['I50'])) {
                $hasCombo = true;
                $findings[] = ['type' => 'Kode Gabung', 'msg' => 'Kombinasi Hipertensi (I10) + Gagal Jantung (I50.x) dapat menggunakan kode gabung I11.0 (Hypertensive heart disease with heart failure).'];
            }

            if ($this->hasPrefix($all, ['E11.9', 'E10.9']) && $this->hasPrefix($all, ['L97', 'R02', 'G63.2', 'H36.0', 'N08.3', 'I79.2'])) {
                $hasCombo = true;
                $findings[] = ['type' => 'Kode Gabung', 'msg' => 'Kode DM tanpa komplikasi (E1x.9) muncul bersama kode komplikasi spesifik — gunakan kode gabung DM berkomplikasi (E1x.2/E1x.3/E1x.4/E1x.5).'];
            }

            if ($this->hasPrefix($all, ['K80']) && $this->hasPrefix($all, ['K81'])) {
                $hasCombo = true;
                $findings[] = ['type' => 'Kode Gabung', 'msg' => 'Kolelitiasis (K80.x) bersama Kolesistitis (K81.x) memiliki kode gabung K80.0 / K80.1 / K80.4.'];
            }

            if ($this->hasPrefix($all, ['J44.9']) && $this->hasPrefix($all, ['J18', 'J20', 'J22'])) {
                $hasCombo = true;
                $findings[] = ['type' => 'Kode Gabung', 'msg' => 'PPOK (J44.9) dengan infeksi saluran napas bawah (J18/J20/J22) disarankan dievaluasi ke kode gabung J44.0.'];
            }

            // B. Cek Urutan Diagnosis (Main Condition / Dagger-Asterisk)
            if ($primary === null) {
                $hasSequence = true;
                $findings[] = ['type' => 'Urutan Diagnosis', 'msg' => 'Diagnosis utama ICD-10 belum terisi.'];
            } else {
                if ($this->matchesAny($primary, $asteriskPrefixes)) {
                    $hasSequence = true;
                    $findings[] = ['type' => 'Urutan Diagnosis', 'msg' => "Diagnosis utama memakai kode manifestasi/asterisk ({$primary}). Kode etiologi (dagger) harus menjadi diagnosis utama."];
                }
                if ($this->matchesAny($primary, $symptomOrZPrefixes) && ! empty($secondary)) {
                    $hasSequence = true;
                    $findings[] = ['type' => 'Urutan Diagnosis', 'msg' => "Diagnosis utama menggunakan kode gejala/sekunder ({$primary}) padahal terdapat diagnosis definitif di sekunder (".implode(', ', $secondary).').'];
                }
                if ($claim->jenis_pelayanan === 'RI' && $this->matchesAny($primary, $minorComorbidPrefixes) && $this->hasPrefix($secondary, $majorAcutePrefixes)) {
                    $hasSequence = true;
                    $findings[] = ['type' => 'Urutan Diagnosis', 'msg' => "Pada Rawat Inap, diagnosis utama ({$primary}) tampak sebagai komorbiditas ringan sementara ada kondisi akut mayor di sekunder — cek aturan Main Condition PMK 26/2021."];
                }
            }

            // C. Cek Aturan Excludes (Saling Eksklusif)
            if ($this->hasPrefix($all, ['E10']) && $this->hasPrefix($all, ['E11'])) {
                $hasExcludes = true;
                $findings[] = ['type' => 'Excludes', 'msg' => 'Excludes1: DM Tipe 1 (E10.x) dan DM Tipe 2 (E11.x) tidak boleh dikode bersamaan pada satu episode.'];
            }
            if ($this->hasPrefix($all, ['E11.9']) && $this->hasPrefix($all, ['E11.0', 'E11.1', 'E11.2', 'E11.3', 'E11.4', 'E11.5', 'E11.6', 'E11.7', 'E11.8'])) {
                $hasExcludes = true;
                $findings[] = ['type' => 'Excludes', 'msg' => 'Excludes: E11.9 (DM tanpa komplikasi) tercatat bersamaan dengan E11 dengan komplikasi spesifik.'];
            }
            if ($this->hasPrefix($all, ['O80']) && ($this->hasPrefix($all, ['O82', 'O81', 'O14', 'O42', 'O60', 'O70', 'O72']))) {
                $hasExcludes = true;
                $findings[] = ['type' => 'Excludes', 'msg' => 'Excludes1: Persalinan normal tunggal (O80) tidak boleh dikode bersamaan dengan SC/tindakan/komplikasi obstetri.'];
            }
            if ($this->hasPrefix($all, ['A09']) && $this->hasPrefix($all, ['K52.9'])) {
                $hasExcludes = true;
                $findings[] = ['type' => 'Excludes', 'msg' => 'Excludes: Gastroenteritis infeksius (A09) dikode bersamaan dengan noninfective gastroenteritis (K52.9).'];
            }
            if ($this->hasPrefix($all, ['J45']) && $this->hasPrefix($all, ['J44'])) {
                $hasExcludes = true;
                $findings[] = ['type' => 'Excludes', 'msg' => 'Perhatian Excludes/Overlap: Asma (J45.x) dan PPOK (J44.x) tercatat bersamaan — pastikan dokumentasi ACOS atau pilih diagnosis sesuai klinis.'];
            }

            if ($hasCombo) {
                $counts['kode_gabung']++;
            }
            if ($hasSequence) {
                $counts['urutan_diagnosis']++;
            }
            if ($hasExcludes) {
                $counts['excludes']++;
            }
            if (empty($findings)) {
                $counts['sesuai']++;
            }

            if (! empty($findings)) {
                $cases->push([
                    'claim' => $claim,
                    'primary' => $primary ?: '-',
                    'secondary' => $secondary,
                    'has_combo' => $hasCombo,
                    'has_sequence' => $hasSequence,
                    'has_excludes' => $hasExcludes,
                    'findings' => $findings,
                ]);
            }
        }

        return [
            'cases' => $cases,
            'summary' => [
                'total_evaluated' => $enriched->count(),
                'issue_cases' => $cases->count(),
                'kode_gabung' => $counts['kode_gabung'],
                'urutan_diagnosis' => $counts['urutan_diagnosis'],
                'excludes' => $counts['excludes'],
                'sesuai' => $counts['sesuai'],
            ],
        ];
    }

    /**
     * 2-5. Cross-check Kode Tindakan ICD-9-CM vs Komponen Tarif Billing RS
     */
    public function auditCategory(Collection $enriched, string $categoryKey): array
    {
        $config = $this->categoryConfig($categoryKey);
        $rows = collect();
        $stats = [
            'total_relevant' => 0,
            'sesuai' => 0,
            'undercoding_tindakan' => 0,
            'billing_nol' => 0,
            'total_component_amount' => 0.0,
        ];

        foreach ($enriched as $ctx) {
            /** @var CasemixClaim $claim */
            $claim = $ctx['claim'];
            $billingAmt = $this->sumBillingFields($ctx['billing'], $config['billing_fields']);
            $extraIndicator = $config['extra_indicator'] ? ($config[$config['extra_indicator']] ?? false) : false;
            $hasBillingOrIndicator = $billingAmt > 0 || $extraIndicator;

            $matchedProcs = $this->filterProcedures($ctx['icd9'], $config['proc_prefixes'], $config['exclude_prefixes'] ?? []);
            $hasProcCode = ! empty($matchedProcs);

            if (! $hasBillingOrIndicator && ! $hasProcCode) {
                continue;
            }

            $stats['total_relevant']++;
            $stats['total_component_amount'] += $billingAmt;

            if ($hasBillingOrIndicator && $hasProcCode) {
                $status = 'SESUAI';
                $statusLabel = 'Sesuai (Kode & Tarif Selaras)';
                $note = 'Komponen tarif '.implode('+', $config['billing_labels']).' dan kode ICD-9-CM ('.implode(', ', $matchedProcs).') sama-sama tercatat.';
                $stats['sesuai']++;
            } elseif ($hasBillingOrIndicator && ! $hasProcCode) {
                $status = 'UNDER_CODE';
                $statusLabel = 'Biaya Ada, Kode Tindakan Kosong';
                $note = 'Terdapat biaya '.$config['title'].' (Rp '.number_format($billingAmt, 0, ',', '.').($extraIndicator ? ' / indikator aktif' : '').') namun kode prosedur ICD-9-CM terkait belum tercantum (potensi undercoding).';
                $stats['undercoding_tindakan']++;
            } else {
                $status = 'ZERO_BILL';
                $statusLabel = 'Kode Ada, Komponen Tarif Rp 0';
                $note = 'Kode prosedur '.implode(', ', $matchedProcs).' tercatat, tetapi komponen biaya '.$config['title'].' di billing_group bernilai Rp 0 (cek mapping tarif RS / billing SIMRS).';
                $stats['billing_nol']++;
            }

            $rows->push([
                'claim' => $claim,
                'billing_amount' => $billingAmt,
                'matched_procs' => $matchedProcs,
                'all_procs' => $ctx['icd9'],
                'extra_value' => $ctx['kantong_darah'] ?? 0,
                'status' => $status,
                'status_label' => $statusLabel,
                'note' => $note,
            ]);
        }

        // Urutkan mismatch dulu agar langsung terlihat coder
        $sortedRows = $rows->sortBy(fn ($r) => $r['status'] === 'SESUAI' ? 1 : 0)->values();

        return [
            'title' => $config['title'],
            'rows' => $sortedRows,
            'summary' => $stats,
        ];
    }

    /**
     * Matriks Cross-Check Seluruh Komponen Tarif (Bedah, Non-Bedah, Radiologi, Darah, Sewa Alat, Lab)
     */
    public function buildCrossCheckMatrix(Collection $enriched): array
    {
        $categories = ['surgery', 'non_surgery', 'radiology', 'blood', 'device_rent', 'laboratory'];
        $matrix = [];
        $allMismatches = collect();

        foreach ($categories as $cat) {
            $res = $this->auditCategory($enriched, $cat);
            $matrix[$cat] = [
                'key' => $cat,
                'title' => $res['title'],
                'summary' => $res['summary'],
            ];

            foreach ($res['rows'] as $r) {
                if ($r['status'] !== 'SESUAI') {
                    $allMismatches->push(array_merge($r, [
                        'category_key' => $cat,
                        'category_title' => $res['title'],
                    ]));
                }
            }
        }

        return [
            'matrix' => $matrix,
            'mismatches' => $allMismatches,
        ];
    }

    protected function categoryConfig(string $key): array
    {
        switch ($key) {
            case 'surgery':
                return [
                'title' => 'Bedah / Operasi',
                'billing_fields' => ['surgical_amt'],
                'billing_labels' => ['Prosedur Bedah'],
                'proc_prefixes' => ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '21', '22', '23', '24', '25', '26', '27', '28', '29', '30', '31', '32', '33', '34', '35', '36', '37', '38', '39', '40', '41', '42', '43', '44', '45', '46', '47', '48', '49', '50', '51', '52', '53', '54', '55', '56', '57', '58', '59', '60', '61', '62', '63', '64', '65', '66', '67', '68', '69', '70', '71', '72', '73', '74', '75', '76', '77', '78', '79', '80', '81', '82', '83', '84', '85', '86'],
                'exclude_prefixes' => ['39.95', '86.07'], // HD non-bedah
                'extra_indicator' => null,
            ];
            case 'non_surgery':
                return [
                'title' => 'Prosedur Non-Bedah',
                'billing_fields' => ['procedure_amt', 'rehab_amt'],
                'billing_labels' => ['Prosedur Non-Bedah', 'Rehabilitasi'],
                'proc_prefixes' => ['39.95', '89', '92', '93', '94', '95', '96', '97', '98', '99'],
                'exclude_prefixes' => ['99.0'], // dipisahkan ke Pelayanan Darah
                'extra_indicator' => null,
            ];
            case 'laboratory':
                return [
                'title' => 'Laboratorium (Mikroskopik/Lab)',
                'billing_fields' => ['laboratory_amt'],
                'billing_labels' => ['Laboratorium'],
                'proc_prefixes' => ['90', '91'],
                'exclude_prefixes' => [],
                'extra_indicator' => null,
            ];
            case 'radiology':
                return [
                'title' => 'Radiologi & Pencitraan',
                'billing_fields' => ['radiology_amt'],
                'billing_labels' => ['Radiologi'],
                'proc_prefixes' => ['87', '88'],
                'exclude_prefixes' => [],
                'extra_indicator' => null,
            ];
            case 'blood':
                return [
                'title' => 'Pelayanan Darah (Transfusi)',
                'billing_fields' => ['blood_amt'],
                'billing_labels' => ['Pelayanan Darah'],
                'proc_prefixes' => ['99.0'],
                'exclude_prefixes' => [],
                'extra_indicator' => 'has_kantong_darah',
            ];
            case 'device_rent':
                return [
                'title' => 'Sewa Alat & Alat Khusus',
                'billing_fields' => ['device_rent_amt', 'device_amt'],
                'billing_labels' => ['Sewa Alat', 'Alat Kesehatan'],
                'proc_prefixes' => ['96.7', '39.95', '37.7', '81.5'],
                'exclude_prefixes' => [],
                'extra_indicator' => 'has_ventilator',
            ];
            default:
                return [
                'title' => 'Prosedur Umum',
                'billing_fields' => ['procedure_amt'],
                'billing_labels' => ['Prosedur'],
                'proc_prefixes' => [],
                'exclude_prefixes' => [],
                'extra_indicator' => null,
            ];
        }
    }

    protected function extractContext(CasemixClaim $claim): array
    {
        $ctx = $claim->extractTxtContext();
        $billing = $ctx['billing_group'];
        $kantongDarah = (int) $ctx['kantong_darah'];
        $ventilatorUsed = ((string) ($ctx['ventilator']['use_ind'] ?? '0')) === '1';

        $primary = filled($claim->primary_icd10) ? strtoupper(trim((string) $claim->primary_icd10)) : null;
        $secondary = collect($claim->secondary_icd10_list ?? [])
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter()
            ->values()
            ->all();

        $allIcd10 = $primary ? array_values(array_unique(array_merge([$primary], $secondary))) : $secondary;
        $icd9 = collect($claim->icd9cm_list ?? [])
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter()
            ->values()
            ->all();

        return [
            'claim' => $claim,
            'primary_icd10' => $primary,
            'secondary_icd10' => $secondary,
            'all_icd10' => $allIcd10,
            'icd9' => $icd9,
            'billing' => $billing,
            'kantong_darah' => $kantongDarah,
            'has_kantong_darah' => $kantongDarah > 0,
            'has_ventilator' => $ventilatorUsed,
        ];
    }

    protected function sumBillingFields(array $billing, array $fields): float
    {
        $total = 0.0;
        foreach ($fields as $f) {
            $total += (float) ($billing[$f] ?? 0);
        }

        return $total;
    }

    protected function filterProcedures(array $procs, array $includePrefixes, array $excludePrefixes = []): array
    {
        $matched = [];
        foreach ($procs as $code) {
            if (! empty($excludePrefixes) && $this->matchesAny($code, $excludePrefixes)) {
                continue;
            }
            if ($this->matchesAny($code, $includePrefixes)) {
                $matched[] = $code;
            }
        }

        return array_values(array_unique($matched));
    }

    protected function hasPrefix(array $codes, array $prefixes): bool
    {
        foreach ($codes as $c) {
            if ($this->matchesAny($c, $prefixes)) {
                return true;
            }
        }

        return false;
    }

    protected function matchesAny(string $code, array $prefixes): bool
    {
        $norm = strtoupper(trim($code));
        foreach ($prefixes as $p) {
            $up = strtoupper(trim($p));
            if ($norm === $up || str_starts_with($norm, $up)) {
                return true;
            }
        }

        return false;
    }
}
