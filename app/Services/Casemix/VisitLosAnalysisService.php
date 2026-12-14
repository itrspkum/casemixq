<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use Illuminate\Support\Collection;

class VisitLosAnalysisService
{
    public const PRB_PREFIXES = [
        'E10' => 'Diabetes Melitus Tipe 1',
        'E11' => 'Diabetes Melitus Tipe 2',
        'I10' => 'Hipertensi Esensial',
        'I11' => 'Penyakit Jantung Hipertensi',
        'I20' => 'Angina Pektoris',
        'I25' => 'Penyakit Jantung Iskemik Kronis',
        'I50' => 'Gagal Jantung',
        'J44' => 'PPOK',
        'J45' => 'Asma Bronkial',
        'G40' => 'Epilepsi',
        'F20' => 'Skizofrenia',
        'I63' => 'Pasca Stroke Iskemik',
        'I69' => 'Sekuel Penyakit Serebrovaskular',
        'M32' => 'SLE (Lupus)',
    ];

    public function getFilteredClaims(array $filters = []): Collection
    {
        $query = CasemixClaim::with([
            'riskAssessment',
            'grouping',
            'recommendations',
            'fragmentationVisit',
            'purification',
            'financialAnalysis',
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
     * 1. Ringkasan Kunjungan, Readmisi, Konsul Internal, Kontrol Pasca RI, KNS, PRB, Radar & Ketidaksesuaian
     */
    public function analyzeRadarAndVisitPatterns(Collection $claims): array
    {
        // Untuk deteksi readmisi, konsul internal, & kontrol pasca RI kita butuh seluruh riwayat pasien lintas filter jenis layanan jika memungkinkan
        $allPatientClaims = CasemixClaim::orderBy('service_date')->orderBy('id')->get();
        $patientBuckets = $allPatientClaims->groupBy(fn (CasemixClaim $c) => $this->patientKey($c))->filter(fn ($g, $k) => ! str_starts_with($k, 'SEP:'));

        $readmissions = collect();
        $internalConsults = collect();
        $postInpatientControls = collect();
        $readmissionClaimIds = [];
        $internalConsultClaimIds = [];
        $postRiClaimIds = [];

        foreach ($patientBuckets as $pKey => $pClaims) {
            $riClaims = $pClaims->where('jenis_pelayanan', 'RI')->sortBy(fn ($c) => optional(($c->admission_date ?? $c->service_date))->format('Y-m-d') ?? '9999-99-99')->values();
            $rjClaims = $pClaims->where('jenis_pelayanan', 'RJ')->sortBy(fn ($c) => optional($c->service_date)->format('Y-m-d') ?? '9999-99-99')->values();

            // A. Readmisi Rawat Inap <= 30 hari
            for ($i = 1; $i < $riClaims->count(); $i++) {
                $prev = $riClaims[$i - 1];
                $curr = $riClaims[$i];
                $prevOut = $prev->discharge_date ?? $prev->service_date;
                $currIn = $curr->admission_date ?? $curr->service_date;
                if ($prevOut && $currIn) {
                    $gap = (int) $prevOut->copy()->startOfDay()->diffInDays($currIn->copy()->startOfDay(), false);
                    if ($gap >= 0 && $gap <= 30) {
                        $readmissionClaimIds[$curr->id] = $gap;
                        $readmissions->push([
                            'claim' => $curr,
                            'prev_claim' => $prev,
                            'gap_days' => $gap,
                            'same_dx' => strtoupper((string) $curr->primary_icd10) === strtoupper((string) $prev->primary_icd10),
                        ]);
                    }
                }
            }

            // B. Konsul Internal (kunjungan RJ pada tanggal sama / <= 1 hari ke poli berbeda)
            for ($i = 1; $i < $rjClaims->count(); $i++) {
                $prev = $rjClaims[$i - 1];
                $curr = $rjClaims[$i];
                if ($prev->service_date && $curr->service_date) {
                    $gap = (int) $prev->service_date->copy()->startOfDay()->diffInDays($curr->service_date->copy()->startOfDay(), false);
                    $diffPoli = filled($prev->poli_name) && filled($curr->poli_name) && strcasecmp(trim($prev->poli_name), trim($curr->poli_name)) !== 0;
                    if ($gap >= 0 && $gap <= 1 && $diffPoli) {
                        $internalConsultClaimIds[$curr->id] = true;
                        $internalConsults->push([
                            'claim' => $curr,
                            'prev_claim' => $prev,
                            'gap_days' => $gap,
                        ]);
                    }
                }
            }

            // C. Kontrol Pasca Rawat Inap (kunjungan RJ dalam 1-14 hari setelah discharge RI)
            foreach ($riClaims as $ri) {
                $riOut = $ri->discharge_date ?? $ri->service_date;
                if (! $riOut) {
                    continue;
                }
                foreach ($rjClaims as $rj) {
                    if (! $rj->service_date) {
                        continue;
                    }
                    $gap = (int) $riOut->copy()->startOfDay()->diffInDays($rj->service_date->copy()->startOfDay(), false);
                    if ($gap >= 1 && $gap <= 14) {
                        $postRiClaimIds[$rj->id] = $gap;
                        $postInpatientControls->push([
                            'claim' => $rj,
                            'ri_claim' => $ri,
                            'gap_days' => $gap,
                        ]);
                        break;
                    }
                }
            }
        }

        // Filter terhadap $claims aktif yang terfilter
        $filteredIds = $claims->pluck('id')->flip();
        $readmissions = $readmissions->filter(fn ($r) => $filteredIds->has($r['claim']->id))->values();
        $internalConsults = $internalConsults->filter(fn ($r) => $filteredIds->has($r['claim']->id))->values();
        $postInpatientControls = $postInpatientControls->filter(fn ($r) => $filteredIds->has($r['claim']->id))->values();

        $fragmentationCases = collect();
        $knsCases = collect();
        $prbCandidates = collect();
        $radarRows = collect();
        $mismatchCases = collect();

        foreach ($claims as $claim) {
            $primary = strtoupper(trim((string) $claim->primary_icd10));

            // Fragmentasi
            if ($claim->fragmentationVisit && $claim->fragmentationVisit->status_color === 'red') {
                $fragmentationCases->push($claim);
            }

            // KNS (Keluhan Non-Spesifik: R-codes, Z00-Z09 umum tanpa prosedur, atau .9 unspecified tanpa prosedur)
            $isRCode = $primary !== '' && str_starts_with($primary, 'R');
            $isGeneralZ = $primary !== '' && (str_starts_with($primary, 'Z00') || str_starts_with($primary, 'Z09') || str_starts_with($primary, 'Z71'));
            if ($isRCode || $isGeneralZ) {
                $knsCases->push([
                    'claim' => $claim,
                    'reason' => $isRCode
                        ? "Diagnosis utama {$primary} merupakan kode gejala/tanda klinis non-spesifik (Bab R)."
                        : "Diagnosis utama {$primary} merupakan kunjungan pemeriksaan/kontrol umum tanpa diagnosis penyakit spesifik.",
                ]);
            }

            // PRB (Program Rujuk Balik - Rawat Jalan kronis)
            $prbLabel = $this->matchPrb($primary);
            if ($claim->jenis_pelayanan === 'RJ' && $prbLabel !== null) {
                $prbCandidates->push([
                    'claim' => $claim,
                    'condition_name' => $prbLabel,
                ]);
            }

            // Radar Berkas Berisiko (skor gabungan multi-faktor)
            $radarSignals = [];
            $radarScore = (int) (optional($claim->riskAssessment)->pending_risk_score ?? 0);

            if (optional($claim->fragmentationVisit)->status_color === 'red') {
                $radarScore += 25;
                $radarSignals[] = 'Fragmentasi RJ ≤ 7 hr';
            }
            if (isset($readmissionClaimIds[$claim->id])) {
                $radarScore += 25;
                $radarSignals[] = "Readmisi {$readmissionClaimIds[$claim->id]} hr";
            }
            if (isset($postRiClaimIds[$claim->id])) {
                $radarScore += 15;
                $radarSignals[] = "Kontrol Pasca RI {$postRiClaimIds[$claim->id]} hr";
            }
            if (isset($internalConsultClaimIds[$claim->id])) {
                $radarScore += 15;
                $radarSignals[] = 'Konsul Internal';
            }
            if (optional($claim->purification)->is_holiday_sep) {
                $radarScore += 20;
                $radarSignals[] = 'SEP Hari Libur';
            }
            if (optional($claim->purification)->is_duplicate) {
                $radarScore += 30;
                $radarSignals[] = 'Duplikasi SEP';
            }
            if ($claim->jenis_pelayanan === 'RI' && (int) $claim->los_days <= 1) {
                $radarScore += 20;
                $radarSignals[] = 'Ranap 1 Hari';
            }
            if ($claim->jenis_pelayanan === 'RI' && (int) $claim->los_days <= 2 && (int) $claim->severity_level >= 2) {
                $radarScore += 20;
                $radarSignals[] = 'LOS Rendah Keparahan Berat';
            }
            if ($claim->recommendations->isNotEmpty()) {
                $radarSignals[] = $claim->recommendations->count().' temuan AI';
            }

            $radarScore = min(100, $radarScore);
            if ($radarScore >= 50 || count($radarSignals) >= 2) {
                $radarRows->push([
                    'claim' => $claim,
                    'radar_score' => $radarScore,
                    'signals' => $radarSignals,
                ]);
            }

            // Kajian Ketidaksesuaian Klaim (grouping mismatch, diagnosis-prosedur mismatch, tariff discrepancy, purification issue)
            $mismatches = [];
            if ($claim->grouping && $claim->grouping->grouping_match_status !== 'match') {
                $mismatches[] = 'Grouping/Severity INA-CBG: '.($claim->grouping->grouper_notes ?: $claim->grouping->grouping_match_status);
            }
            foreach ($claim->recommendations as $rec) {
                if (in_array($rec->issue_type, ['ketidaksesuaian_diagnosis_dan_tindakan', 'severity_mismatch', 'undercoding_komorbiditas', 'prosedur_tidak_terkode'], true)) {
                    $mismatches[] = $rec->title;
                }
            }
            if ($claim->purification && $claim->purification->purification_status !== 'BERSIH') {
                $mismatches[] = 'Purifikasi: '.implode('; ', $claim->purification->issues ?? []);
            }
            if (! empty($mismatches)) {
                $mismatchCases->push([
                    'claim' => $claim,
                    'mismatches' => array_values(array_unique($mismatches)),
                ]);
            }
        }

        return [
            'readmissions' => $readmissions,
            'internal_consults' => $internalConsults,
            'post_inpatient_controls' => $postInpatientControls,
            'fragmentation_cases' => $fragmentationCases,
            'kns_cases' => $knsCases,
            'prb_candidates' => $prbCandidates,
            'radar_rows' => $radarRows->sortByDesc('radar_score')->values(),
            'mismatch_cases' => $mismatchCases,
            'summary' => [
                'total_claims' => $claims->count(),
                'fragmentation_count' => $fragmentationCases->count(),
                'readmission_count' => $readmissions->count(),
                'internal_consult_count' => $internalConsults->count(),
                'post_ri_control_count' => $postInpatientControls->count(),
                'kns_count' => $knsCases->count(),
                'prb_count' => $prbCandidates->count(),
                'radar_high_count' => $radarRows->where('radar_score', '>=', 70)->count(),
                'radar_total_count' => $radarRows->count(),
                'mismatch_count' => $mismatchCases->count(),
            ],
        ];
    }

    /**
     * 2. Tingkat Keparahan 3 (Berat) & LOS Tinggi
     */
    public function analyzeSeverity3AndHighLos(Collection $claims): array
    {
        $highLosThreshold = 10;

        $sev3Claims = $claims->where('severity_level', 3)->values();
        $highLosClaims = $claims->filter(fn (CasemixClaim $c) => $c->jenis_pelayanan === 'RI' && (int) $c->los_days >= $highLosThreshold)->values();

        $combined = $claims->filter(fn (CasemixClaim $c) => (int) $c->severity_level === 3 || ($c->jenis_pelayanan === 'RI' && (int) $c->los_days >= $highLosThreshold))
            ->map(function (CasemixClaim $c) use ($highLosThreshold) {
                $tags = [];
                if ((int) $c->severity_level === 3) {
                    $tags[] = 'Severity 3 (Berat)';
                }
                if ($c->jenis_pelayanan === 'RI' && (int) $c->los_days >= $highLosThreshold) {
                    $tags[] = "LOS Tinggi ({$c->los_days} hr)";
                }

                return [
                    'claim' => $c,
                    'tags' => $tags,
                    'diff' => (float) $c->tarif_inacbg - (float) $c->tarif_rs,
                ];
            })->sortByDesc(fn ($r) => $r['claim']->los_days)->values();

        $severityDist = [
            'Level 0 (RJ)' => $claims->where('severity_level', 0)->count(),
            'Level I (Ringan)' => $claims->where('severity_level', 1)->count(),
            'Level II (Sedang)' => $claims->where('severity_level', 2)->count(),
            'Level III (Berat)' => $sev3Claims->count(),
        ];

        return [
            'rows' => $combined,
            'severity_dist' => $severityDist,
            'summary' => [
                'sev3_count' => $sev3Claims->count(),
                'high_los_count' => $highLosClaims->count(),
                'both_count' => $sev3Claims->filter(fn ($c) => $c->jenis_pelayanan === 'RI' && (int) $c->los_days >= $highLosThreshold)->count(),
                'avg_los_sev3' => round((float) $sev3Claims->avg('los_days'), 1),
                'total_inacbg_sev3' => (float) $sev3Claims->sum('tarif_inacbg'),
                'total_rs_sev3' => (float) $sev3Claims->sum('tarif_rs'),
            ],
        ];
    }

    /**
     * 3. Keparahan Ringan & LOS Rendah (serta Anomali Keparahan Berat + LOS Rendah)
     */
    public function analyzeMildAndLowLos(Collection $claims): array
    {
        $riClaims = $claims->where('jenis_pelayanan', 'RI')->values();

        // A. Keparahan Ringan (Severity 1) dengan LOS >= 5 hari (potensi undercoding CC/MCC)
        $mildLongLos = $riClaims->filter(fn (CasemixClaim $c) => (int) $c->severity_level === 1 && (int) $c->los_days >= 5)
            ->map(fn (CasemixClaim $c) => [
                'claim' => $c,
                'issue' => "Severity I (Ringan) tetapi dirawat {$c->los_days} hari — cek kemungkinan komorbiditas/komplikasi (CC/MCC) belum terkode.",
                'potential_gain' => (float) (optional($c->financialAnalysis)->potential_after_verification ?? 0),
            ])->values();

        // B. LOS Rendah (<= 2 hari RI) dengan Keparahan Berat (Severity II atau III) -> risiko audit BPJS!
        $lowLosSevere = $riClaims->filter(fn (CasemixClaim $c) => (int) $c->los_days <= 2 && (int) $c->severity_level >= 2)
            ->map(fn (CasemixClaim $c) => [
                'claim' => $c,
                'issue' => "LOS singkat ({$c->los_days} hari) dengan Keparahan Level {$c->severity_level} — berisiko audit verifikator; lampirkan bukti kegawatdaruratan/rujuk/meninggal/tindakan cito.",
            ])->values();

        // C. Seluruh kelompok Keparahan Ringan (Sev 1) dan seluruh kelompok LOS Rendah (<= 2 hr RI)
        $allMild = $riClaims->where('severity_level', 1)->values();
        $allLowLos = $riClaims->filter(fn (CasemixClaim $c) => (int) $c->los_days <= 2)->values();

        return [
            'mild_long_los' => $mildLongLos,
            'low_los_severe' => $lowLosSevere,
            'summary' => [
                'total_ri' => $riClaims->count(),
                'mild_count' => $allMild->count(),
                'low_los_count' => $allLowLos->count(),
                'mild_long_los_count' => $mildLongLos->count(),
                'low_los_severe_count' => $lowLosSevere->count(),
                'potential_undercoding_gain' => (float) $mildLongLos->sum('potential_gain'),
            ],
        ];
    }

    /**
     * 4. Rawat Inap Satu Hari & Sesi Terapi
     */
    public function analyzeOneDayAndTherapySessions(Collection $claims): array
    {
        // A. Rawat Inap Satu Hari (RI dengan LOS <= 1 atau admission_date == discharge_date)
        $oneDayInpatient = $claims->filter(function (CasemixClaim $c) {
            if ($c->jenis_pelayanan !== 'RI') {
                return false;
            }
            $sameDayDates = $c->admission_date && $c->discharge_date && $c->admission_date->isSameDay($c->discharge_date);

            return (int) $c->los_days <= 1 || $sameDayDates;
        })->map(function (CasemixClaim $c) {
            $discharge = strtolower((string) $c->discharge_status);
            $hasValidReason = str_contains($discharge, 'meninggal')
                || str_contains($discharge, 'rujuk')
                || str_contains($discharge, 'aps')
                || str_contains($discharge, '4')
                || ! empty($c->icd9cm_list);

            return [
                'claim' => $c,
                'status' => $hasValidReason ? 'TERINDIKASI_WAJAR' : 'PERLU_JUSTIFIKASI_RI',
                'note' => $hasValidReason
                    ? 'Terdapat tindakan/status pulang khusus (rujuk/meninggal/ODC bedah) — pastikan resume medis IGD/tindakan terlampir.'
                    : 'Rawat Inap 1 hari tanpa tindakan khusus tercatat — berisiko dinilai cukup Rawat Jalan oleh verifikator BPJS.',
            ];
        })->values();

        // B. Sesi Terapi (HD, Kemoterapi, Radioterapi, Rehabilitasi, Transfusi)
        $therapyRules = [
            'Hemodialisis' => ['dx' => ['N18.5', 'N18.6'], 'px' => ['39.95']],
            'Kemoterapi' => ['dx' => ['Z51.1'], 'px' => ['99.25']],
            'Radioterapi' => ['dx' => ['Z51.0'], 'px' => ['92.2']],
            'Rehabilitasi Medik' => ['dx' => ['Z50'], 'px' => ['93.']],
            'Transfusi Berulang' => ['dx' => ['D56', 'D61', 'D64'], 'px' => ['99.0']],
        ];

        $therapyRows = collect();
        $therapyCounts = array_fill_keys(array_keys($therapyRules), 0);

        foreach ($claims as $claim) {
            $allDx = array_filter(array_merge([$claim->primary_icd10], $claim->secondary_icd10_list ?? []));
            $allPx = $claim->icd9cm_list ?? [];

            foreach ($therapyRules as $label => $rule) {
                $dxHit = $this->matchesAnyPrefix($allDx, $rule['dx']);
                $pxHit = $this->matchesAnyPrefix($allPx, $rule['px']);
                if ($dxHit || $pxHit) {
                    $therapyCounts[$label]++;
                    $therapyRows->push([
                        'claim' => $claim,
                        'therapy_type' => $label,
                        'dx_hit' => $dxHit,
                        'px_hit' => $pxHit,
                    ]);
                    break;
                }
            }
        }

        return [
            'one_day_inpatient' => $oneDayInpatient,
            'therapy_rows' => $therapyRows,
            'therapy_counts' => $therapyCounts,
            'summary' => [
                'one_day_count' => $oneDayInpatient->count(),
                'one_day_needs_justification' => $oneDayInpatient->where('status', 'PERLU_JUSTIFIKASI_RI')->count(),
                'one_day_value' => (float) $oneDayInpatient->sum(fn ($r) => (float) $r['claim']->tarif_inacbg),
                'therapy_total_sessions' => $therapyRows->count(),
                'therapy_unique_patients' => $therapyRows->map(fn ($r) => $this->patientKey($r['claim']))->unique()->count(),
                'therapy_value' => (float) $therapyRows->sum(fn ($r) => (float) $r['claim']->tarif_inacbg),
            ],
        ];
    }

    protected function patientKey(CasemixClaim $claim): string
    {
        if (filled($claim->no_peserta_hash)) {
            return 'BPJS:'.$claim->no_peserta_hash;
        }
        if (filled($claim->patient_nik_hash)) {
            return 'NIK:'.$claim->patient_nik_hash;
        }
        if (filled($claim->patient_mrn_hash)) {
            return 'RM:'.$claim->patient_mrn_hash;
        }

        return 'SEP:'.$claim->no_sep;
    }

    protected function matchPrb(string $icd10): ?string
    {
        foreach (self::PRB_PREFIXES as $prefix => $label) {
            if ($icd10 !== '' && str_starts_with($icd10, $prefix)) {
                return $label;
            }
        }

        return null;
    }

    protected function matchesAnyPrefix(array $codes, array $prefixes): bool
    {
        foreach ($codes as $code) {
            $norm = strtoupper(trim((string) $code));
            foreach ($prefixes as $p) {
                $up = strtoupper(trim((string) $p));
                if ($norm === $up || str_starts_with($norm, $up)) {
                    return true;
                }
            }
        }

        return false;
    }
}
