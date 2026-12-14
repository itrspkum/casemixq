<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use App\Models\ClaimRecommendation;
use App\Models\TariffReference;
use Illuminate\Support\Collection;

class ClaimAnalysisEngine
{
    /**
     * Perform 14-point Casemix & INA-CBG analysis on a single claim.
     * Strict rule: Never invent new diagnoses or procedures without medical record verification.
     *
     * @return array<string, mixed>
     */
    public function analyzeClaim(
        CasemixClaim $claim,
        Collection $codingLookup,
        Collection $tariffLookup,
        bool $isDuplicateInBatch = false
    ): array {
        $findings = [];
        $secondaryCodes = $claim->secondary_icd10_list ?? [];
        $procedureCodes = $claim->icd9cm_list ?? [];
        $primaryCode = strtoupper((string) $claim->primary_icd10);
        $inacbgCode = strtoupper((string) $claim->inacbg_code);
        $severity = (int) $claim->severity_level;
        $los = max(1, (int) $claim->los_days);
        $tarifInacbg = (float) $claim->tarif_inacbg;
        $tarifRs = (float) $claim->tarif_rs;

        $primaryRef = $primaryCode ? $codingLookup->get('ICD10:'.$primaryCode) : null;
        $hasCc = false;
        $hasMcc = false;
        foreach ($secondaryCodes as $sec) {
            $secRef = $codingLookup->get('ICD10:'.strtoupper($sec));
            if (optional($secRef)->is_mcc) {
                $hasMcc = true;
            }
            if (optional($secRef)->is_cc) {
                $hasCc = true;
            }
        }
        foreach ($procedureCodes as $proc) {
            $procRef = $codingLookup->get('ICD9CM:'.strtoupper($proc));
            if (optional($procRef)->is_mcc) {
                $hasMcc = true;
            }
        }

        // 1 & 8. Kesesuaian diagnosis utama & Potensi kesalahan ICD-10
        if (blank($primaryCode)) {
            $findings[] = $this->makeFinding(
                $claim,
                'kesalahan_icd10_diagnosis_utama',
                ['primary_icd10' => null, 'inacbg_code' => $inacbgCode],
                'Diagnosis utama (ICD-10) kosong pada data TXT ekspor.',
                'Resume medis & lembar masuk/keluar pasien.',
                'Lengkapi kode ICD-10 diagnosis utama sesuai resume medis DPJP sebelum grouping ulang.',
                null,
                95,
                'Medical Coder'
            );
        } elseif (! preg_match('/^[A-TV-Z][0-9]{2}(\.[0-9A-Z]{1,2})?$/', $primaryCode)) {
            $findings[] = $this->makeFinding(
                $claim,
                'kesalahan_icd10_format',
                ['primary_icd10' => $primaryCode],
                "Format kode ICD-10 utama '{$primaryCode}' tidak sesuai kaidah standar WHO ICD-10.",
                'Buku ICD-10 Volume 1 & 3 serta resume medis.',
                'Verifikasi penulisan kode ICD-10 utama pada aplikasi E-Klaim agar tidak ditolak oleh verifikator.',
                null,
                90,
                'Medical Coder'
            );
        } elseif (str_ends_with($primaryCode, '.9') && ($claim->jenis_pelayanan === 'RI' && $los >= 4)) {
            $findings[] = $this->makeFinding(
                $claim,
                'kesesuaian_diagnosis_utama_nonspesifik',
                ['primary_icd10' => $primaryCode, 'los_days' => $los, 'tarif_rs' => $tarifRs],
                "Diagnosis utama menggunakan kode tidak spesifik ({$primaryCode}) pada rawat inap dengan lama rawat {$los} hari.",
                'Resume medis, catatan perkembangan terintegrasi (CPPT), dan hasil penunjang.',
                'Lakukan review dokter/coder untuk memastikan apakah tersedia diagnosis yang lebih spesifik sesuai dokumentasi klinis resmi.',
                null,
                78,
                'Medical Coder & DPJP'
            );
        }

        // 2. Kesesuaian diagnosis sekunder (duplikasi dengan primer / kode CC butuh bukti)
        if (in_array($primaryCode, $secondaryCodes, true)) {
            $findings[] = $this->makeFinding(
                $claim,
                'kesesuaian_diagnosis_sekunder_duplikat',
                ['primary_icd10' => $primaryCode, 'secondary_icd10' => $secondaryCodes],
                "Kode diagnosis sekunder menduplikasi diagnosis utama ({$primaryCode}).",
                'Daftar diagnosis di resume medis.',
                'Bersihkan kode duplikat pada daftar diagnosis sekunder di E-Klaim.',
                null,
                92,
                'Medical Coder'
            );
        }

        // 3 & 4 & 11. Potensi komorbiditas/komplikasi belum terdokumentasi & potensi undercoding
        $nextTariffImpact = $this->estimateNextSeverityDiff($claim, $tariffLookup, $severity + 1);
        if ($claim->jenis_pelayanan === 'RI' && $severity === 1 && empty($secondaryCodes) && ($los >= 5 || ($tarifInacbg > 0 && $tarifRs > $tarifInacbg * 1.35))) {
            $findings[] = $this->makeFinding(
                $claim,
                'potensi_undercoding_komorbiditas',
                [
                    'severity_level' => $severity,
                    'los_days' => $los,
                    'tarif_inacbg' => $tarifInacbg,
                    'tarif_rs' => $tarifRs,
                    'secondary_icd10' => $secondaryCodes,
                ],
                "Klaim rawat inap Severity I tanpa diagnosis sekunder, namun LOS mencapai {$los} hari dan/atau billing RS (Rp ".number_format($tarifRs, 0, ',', '.').') melebihi 135% tarif INA-CBG.',
                'Resume medis, CPPT, hasil laboratorium (elektrolit, Hb, ureum/kreatinin, GDS), dan terapi yang diberikan.',
                'VERIFIKASI REKAM MEDIS: Periksa apakah terdapat kondisi penyerta/komplikasi yang nyata ditatalaksana dokter namun belum tertulis di resume atau belum dikode coder.',
                $nextTariffImpact,
                76,
                'Tim Casemix & DPJP'
            );
        }

        // Specific clinical check: E11.9 inpatient with long LOS
        if ($primaryCode === 'E11.9' && $claim->jenis_pelayanan === 'RI' && $los >= 4) {
            $findings[] = $this->makeFinding(
                $claim,
                'kesesuaian_diagnosis_utama_komplikasi',
                ['primary_icd10' => $primaryCode, 'los_days' => $los],
                'Diabetes Melitus tipe 2 dikode tanpa komplikasi (E11.9) padahal pasien menjalani rawat inap >= 4 hari.',
                'Catatan klinis DPJP, hasil lab GDS/HbA1c/fungsi ginjal, dan pemeriksaan ulkus/ketoasidosis.',
                'Klarifikasi ke DPJP apakah pasien dirawat karena komplikasi spesifik DM (E11.0-E11.8) sesuai bukti rekam medis.',
                $nextTariffImpact,
                80,
                'DPJP & Medical Coder'
            );
        }

        // 5 & 6 & 9. Potensi prosedur belum terkode & ketidaksesuaian diagnosis-tindakan & ICD-9-CM
        if ($primaryRef && ! empty($primaryRef->typical_procedures) && empty($procedureCodes)) {
            $expectedProcs = implode(', ', $primaryRef->typical_procedures);
            $findings[] = $this->makeFinding(
                $claim,
                'potensi_prosedur_belum_terkode',
                ['primary_icd10' => $primaryCode, 'expected_typical_procedures' => $primaryRef->typical_procedures, 'icd9cm_list' => $procedureCodes],
                "Diagnosis utama {$primaryCode} ({$primaryRef->description_id}) umumnya memiliki tindakan penunjang/operatif ({$expectedProcs}), namun tidak ada kode ICD-9-CM yang tercatat.",
                'Laporan operasi, lembar tindakan medis, hasil radiologi (Foto Thorax/CT Scan), atau lembar hemodialisis.',
                'Verifikasi berkas tindakan/penunjang; jika prosedur benar dilakukan dan terdokumentasi sah, lengkapi kode ICD-9-CM pada E-Klaim.',
                $this->estimateSurgicalGroupingGap($claim, $tariffLookup),
                82,
                'Medical Coder'
            );
        }

        foreach ($procedureCodes as $proc) {
            if (! preg_match('/^[0-9]{2}(\.[0-9]{1,2})?$/', $proc)) {
                $findings[] = $this->makeFinding(
                    $claim,
                    'kesalahan_icd9cm_format',
                    ['icd9cm' => $proc],
                    "Format kode prosedur ICD-9-CM '{$proc}' tidak standar.",
                    'Buku ICD-9-CM & laporan tindakan.',
                    'Perbaiki format kode ICD-9-CM sesuai standar E-Klaim.',
                    null,
                    88,
                    'Medical Coder'
                );
            }
        }

        // O82.9 without 74.x or K35.8 without 47.0x
        if (str_starts_with($primaryCode, 'O82') && ! collect($procedureCodes)->contains(fn ($p) => str_starts_with($p, '74.'))) {
            $findings[] = $this->makeFinding(
                $claim,
                'ketidaksesuaian_diagnosis_dan_tindakan',
                ['primary_icd10' => $primaryCode, 'icd9cm_list' => $procedureCodes],
                'Diagnosis persalinan Sectio Caesarea (O82.x) tidak disertai kode prosedur SC (ICD-9-CM 74.x).',
                'Laporan operasi Sectio Caesarea dan lembar anestesi.',
                'Wajib sinkronkan laporan operasi dengan kode tindakan 74.1 sebelum pengajuan klaim agar tidak terjadi mismatch grouping.',
                null,
                94,
                'Medical Coder'
            );
        }

        // 10 & 13. Potensi kesalahan grouping INA-CBG & ketidaksesuaian severity
        if (blank($inacbgCode)) {
            $findings[] = $this->makeFinding(
                $claim,
                'kesalahan_grouping_inacbg',
                ['inacbg_code' => null, 'grouper_status' => $claim->grouper_status],
                'Kode INA-CBG belum terbentuk (ungrouped) pada file ekspor.',
                'Aplikasi E-Klaim Grouper & kelengkapan variabel wajib (tanggal masuk/keluar, cara pulang, berat lahir/LOS).',
                'Lakukan proses grouper ulang pada aplikasi E-Klaim.',
                null,
                96,
                'Medical Coder'
            );
        } else {
            if (($hasMcc || $hasCc) && $severity === 1) {
                $targetSev = $hasMcc ? 3 : 2;
                $sevGap = $this->estimateNextSeverityDiff($claim, $tariffLookup, $targetSev);
                $findings[] = $this->makeFinding(
                    $claim,
                    'ketidaksesuaian_severity_undercoding',
                    ['inacbg_code' => $inacbgCode, 'severity_level' => $severity, 'secondary_icd10' => $secondaryCodes, 'has_mcc' => $hasMcc, 'has_cc' => $hasCc],
                    'Terdapat diagnosis sekunder kategori '.($hasMcc ? 'MCC' : 'CC')." pada data TXT namun Severity Level masih tercatat Level {$severity}.",
                    'Hasil grouper E-Klaim, urutan diagnosis, serta bukti klinis/lab diagnosis sekunder tersebut.',
                    'Lakukan re-grouping INA-CBG setelah memastikan bukti klinis diagnosis CC/MCC lengkap di rekam medis.',
                    $sevGap,
                    87,
                    'Medical Coder & Casemix'
                );
            }

            // 12. Potensi Overcoding (Severity 3 without MCC or short LOS)
            if ($severity === 3 && ! $hasMcc && $claim->jenis_pelayanan === 'RI') {
                $findings[] = $this->makeFinding(
                    $claim,
                    'potensi_overcoding_severity',
                    ['inacbg_code' => $inacbgCode, 'severity_level' => $severity, 'secondary_icd10' => $secondaryCodes, 'los_days' => $los],
                    'Klaim tercatat Severity Level III tanpa adanya diagnosis sekunder MCC yang teridentifikasi pada referensi lokal.',
                    'Resume medis, bukti kriteria diagnosis berat (AGD, SOFA/sepsis, ventilator), dan aturan kaidah koding BPJS.',
                    'Audit ulang kelayakan Severity III agar klaim tidak terkena pending verifikator atau koreksi pasca-klaim.',
                    null,
                    79,
                    'Verifikator Internal'
                );
            }
        }

        // 14. Ketidaksesuaian tarif
        $refTariff = $this->findReferenceTariff($tariffLookup, $inacbgCode, $claim->kelas_rawat, $severity);
        if ($refTariff && $tarifInacbg > 0 && abs((float) $refTariff->tariff_amount - $tarifInacbg) > 50000) {
            $diff = (float) $refTariff->tariff_amount - $tarifInacbg;
            $findings[] = $this->makeFinding(
                $claim,
                'ketidaksesuaian_tarif_referensi',
                ['tarif_inacbg_txt' => $tarifInacbg, 'tarif_referensi' => (float) $refTariff->tariff_amount, 'kelas_rawat' => $claim->kelas_rawat],
                'Tarif INA-CBG di TXT (Rp '.number_format($tarifInacbg, 0, ',', '.').') berbeda dengan tarif referensi resmi kelas/regional (Rp '.number_format((float) $refTariff->tariff_amount, 0, ',', '.').').',
                'Setting kelas rumah sakit, regional tarif, dan kelas hak rawat pasien di E-Klaim.',
                'Verifikasi parameter kelas rawat dan tarif resmi PMK 3/2023 pada aplikasi E-Klaim.',
                $diff > 0 ? $diff : null,
                85,
                'Tim Casemix'
            );
        }

        // 7. Ketidaksesuaian resume medis (wajib flag verifikasi karena TXT tidak memuat isi berkas medis)
        if (! $claim->has_medical_record_attached && ($severity >= 2 || $claim->claim_status === 'pending_actual' || $tarifRs > 5000000)) {
            $findings[] = $this->makeFinding(
                $claim,
                'verifikasi_resume_medis',
                ['has_medical_record_attached' => false, 'severity_level' => $severity, 'claim_status' => $claim->claim_status],
                'Data TXT hanya berisi ringkasan kode klaim tanpa isi resume medis dan hasil penunjang.',
                'Resume medis ditandatangani DPJP, CPPT, hasil lab/radiologi, dan bukti SEP.',
                'PERLU VERIFIKASI REKAM MEDIS: Pastikan seluruh diagnosis dan tindakan yang diklaim tertulis eksplisit pada resume medis.',
                null,
                90,
                'Verifikator Internal'
            );
        }

        if ($isDuplicateInBatch) {
            $findings[] = $this->makeFinding(
                $claim,
                'potensi_duplikasi_sep',
                ['no_sep' => $claim->no_sep, 'row_number' => $claim->row_number],
                "Nomor SEP {$claim->no_sep} terdeteksi lebih dari satu kali pada batch upload TXT yang sama.",
                'Daftar SEP pada file TXT dan VClaim BPJS.',
                'Periksa apakah merupakan duplikasi ekspor atau klaim ganda sebelum pengiriman berkas.',
                null,
                97,
                'Tim Casemix'
            );
        }

        // Persist recommendations
        foreach ($findings as $f) {
            ClaimRecommendation::create($f);
        }

        // Update grouping suggestion if severity upgrade is indicated
        if (($hasMcc || $hasCc) && $severity === 1 && $inacbgCode && preg_match('/^([A-Z]-\d+-\d+-)(I|II|III|0)$/', $inacbgCode, $m)) {
            $suggestedSev = $hasMcc ? 3 : 2;
            $roman = $suggestedSev === 3 ? 'III' : 'II';
            $claim->grouping()->update([
                'suggested_inacbg_code' => $m[1].$roman,
                'suggested_severity_level' => $suggestedSev,
                'grouping_match_status' => 'review_needed',
                'grouper_notes' => 'Terdeteksi diagnosis sekunder CC/MCC; perlu verifikasi rekam medis & re-grouping.',
            ]);
        }

        return [
            'findings_count' => count($findings),
            'findings' => $findings,
            'has_cc' => $hasCc,
            'has_mcc' => $hasMcc,
            'suggested_severity' => ($hasMcc ? 3 : ($hasCc ? max(2, $severity) : $severity)),
        ];
    }

    protected function makeFinding(
        CasemixClaim $claim,
        string $issueType,
        array $sourceData,
        string $reason,
        string $evidence,
        string $recommendation,
        ?float $financialImpact,
        int $confidence,
        string $assignedUnit
    ): array {
        return [
            'claim_id' => $claim->id,
            'import_id' => $claim->import_id,
            'no_sep' => $claim->no_sep,
            'issue_type' => $issueType,
            'source_data' => $sourceData,
            'finding_reason' => $reason,
            'evidence_to_check' => $evidence,
            'recommendation' => $recommendation,
            'financial_impact' => $financialImpact !== null ? round(max(0, $financialImpact), 2) : null,
            'confidence_level' => $confidence,
            'followup_status' => 'open',
            'assigned_unit' => $assignedUnit,
        ];
    }

    protected function findReferenceTariff(Collection $tariffLookup, ?string $inacbgCode, ?string $kelas, int $severity): ?TariffReference
    {
        if (blank($inacbgCode)) {
            return null;
        }

        return $tariffLookup->first(function (TariffReference $t) use ($inacbgCode, $kelas, $severity) {
            return strtoupper($t->inacbg_code) === strtoupper($inacbgCode)
                && (string) $t->kelas_rawat === (string) $kelas
                && (int) $t->severity_level === $severity;
        }) ?? $tariffLookup->first(fn (TariffReference $t) => strtoupper($t->inacbg_code) === strtoupper($inacbgCode));
    }

    protected function estimateNextSeverityDiff(CasemixClaim $claim, Collection $tariffLookup, int $targetSeverity): ?float
    {
        $inacbg = strtoupper((string) $claim->inacbg_code);
        if (! preg_match('/^([A-Z]-\d+-\d+-)(I|II|III|0)$/', $inacbg, $m)) {
            return null;
        }
        switch (min(3, max(1, $targetSeverity))) {
            case 3:
                $targetRoman = 'III';
                break;
            case 2:
                $targetRoman = 'II';
                break;
            default:
                $targetRoman = 'I';
                break;
        }
        $targetCode = $m[1].$targetRoman;
        $targetRef = $this->findReferenceTariff($tariffLookup, $targetCode, $claim->kelas_rawat, min(3, $targetSeverity));
        if (! $targetRef) {
            return null;
        }
        $diff = (float) $targetRef->tariff_amount - (float) $claim->tarif_inacbg;

        return $diff > 0 ? $diff : null;
    }

    protected function estimateSurgicalGroupingGap(CasemixClaim $claim, Collection $tariffLookup): ?float
    {
        // Only estimate if an official higher-level reference tariff exists for same CMG or procedure context
        if ((float) $claim->tarif_rs > (float) $claim->tarif_inacbg && (float) $claim->tarif_inacbg > 0) {
            $nextDiff = $this->estimateNextSeverityDiff($claim, $tariffLookup, ((int) $claim->severity_level) + 1);

            return $nextDiff;
        }

        return null;
    }
}
