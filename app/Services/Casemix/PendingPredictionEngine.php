<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use App\Models\ClaimRiskAssessment;
use Illuminate\Support\Collection;

class PendingPredictionEngine
{
    public const CATEGORIES = [
        'pending_administrasi' => 'Pending Administrasi',
        'pending_diagnosis' => 'Pending Diagnosis',
        'pending_coding' => 'Pending Coding',
        'pending_prosedur' => 'Pending Prosedur',
        'pending_resume_medis' => 'Pending Resume Medis',
        'pending_dokumen_penunjang' => 'Pending Dokumen Penunjang',
        'pending_ketidaksesuaian_sep' => 'Pending Ketidaksesuaian SEP',
        'pending_kelas_rawat' => 'Pending Kelas Rawat',
        'pending_data_pelayanan' => 'Pending Data Pelayanan',
        'pending_grouping_inacbg' => 'Pending Grouping INA-CBG',
        'pending_duplikasi_klaim' => 'Pending Duplikasi Klaim',
        'pending_ketidaksesuaian_episode' => 'Pending Ketidaksesuaian Episode',
    ];

    public function assessClaim(
        CasemixClaim $claim,
        array $analysisResult,
        Collection $codingLookup,
        bool $isDuplicateInBatch = false
    ): ClaimRiskAssessment {
        $score = 10; // Baseline minimal risk because TXT lacks medical record verification
        $triggered = [];
        $factors = [];
        $mismatches = [];
        $requiredDocs = ['SEP BPJS', 'Resume Medis Ditandatangani DPJP'];

        $isActualPending = $claim->claim_status === 'pending_actual';
        $primaryCode = strtoupper((string) $claim->primary_icd10);
        $secondaryCodes = $claim->secondary_icd10_list ?? [];
        $procedureCodes = $claim->icd9cm_list ?? [];
        $severity = (int) $claim->severity_level;

        // 1. Administrasi & 7. Ketidaksesuaian SEP
        if (blank($claim->no_sep) || strlen((string) $claim->no_sep) < 12) {
            $score += 25;
            $triggered['pending_ketidaksesuaian_sep'] = 25;
            $triggered['pending_administrasi'] = 15;
            $factors[] = 'Format Nomor SEP tidak standar atau terlalu pendek.';
            $mismatches[] = ['field' => 'no_sep', 'value' => $claim->no_sep, 'issue' => 'Format SEP perlu verifikasi VClaim'];
            $requiredDocs[] = 'Cetakan SEP VClaim Aktif';
        }
        if (blank($claim->no_peserta_masked)) {
            $score += 10;
            $triggered['pending_administrasi'] = ($triggered['pending_administrasi'] ?? 0) + 10;
            $factors[] = 'Nomor Kartu BPJS peserta tidak tercantum pada file TXT.';
            $requiredDocs[] = 'Kartu Identitas Peserta JKN-KIS';
        }

        // 2. Diagnosis & 3. Coding
        if (blank($primaryCode)) {
            $score += 30;
            $triggered['pending_diagnosis'] = 30;
            $triggered['pending_coding'] = 25;
            $factors[] = 'Diagnosis utama (ICD-10) kosong.';
        } elseif (str_ends_with($primaryCode, '.9') && $claim->jenis_pelayanan === 'RI') {
            $score += 14;
            $triggered['pending_diagnosis'] = ($triggered['pending_diagnosis'] ?? 0) + 14;
            $factors[] = "Diagnosis utama tidak spesifik ({$primaryCode}) pada rawat inap berisiko ditanyakan verifikator.";
        }

        if (in_array($primaryCode, $secondaryCodes, true)) {
            $score += 15;
            $triggered['pending_coding'] = ($triggered['pending_coding'] ?? 0) + 15;
            $factors[] = "Terdapat duplikasi kode antara diagnosis utama dan sekunder ({$primaryCode}).";
        }

        // High-audit ICD-10 codes (Sepsis, Acute Resp Failure, Stroke, DBD, CKD/HD)
        $highAuditMap = [
            'A41.9' => ['Skor SOFA/qSOFA, Kultur Darah, Laktat', 22],
            'J96.0' => ['Hasil Analisa Gas Darah (AGD) & Lembar Oksigenasi/ICU', 22],
            'I63.9' => ['Hasil CT-Scan Kepala & Penilaian Defisit Neurologis', 18],
            'A91' => ['Bukti Lab Trombositopenia, Hematokrit Serial, NS1/IgM', 15],
            'N18.5' => ['Hasil Ureum/Kreatinin/eGFR & Lembar HD', 14],
            'O82.9' => ['Indikasi Medis SC & Laporan Operasi', 16],
        ];

        $allCodes = array_unique(array_filter(array_merge([$primaryCode], $secondaryCodes)));
        foreach ($allCodes as $code) {
            if (isset($highAuditMap[$code])) {
                [$doc, $pts] = $highAuditMap[$code];
                $score += $pts;
                $triggered['pending_dokumen_penunjang'] = ($triggered['pending_dokumen_penunjang'] ?? 0) + $pts;
                $factors[] = "Kode {$code} termasuk kasus yang sering diaudit verifikator BPJS terkait kelengkapan bukti klinis.";
                $requiredDocs[] = $doc;
            }
        }

        // 4. Prosedur
        $primaryRef = $primaryCode ? $codingLookup->get('ICD10:'.$primaryCode) : null;
        if ($primaryRef && ! empty($primaryRef->typical_procedures) && empty($procedureCodes)) {
            $score += 18;
            $triggered['pending_prosedur'] = 18;
            $factors[] = "Diagnosis {$primaryCode} tidak disertai kode prosedur ICD-9-CM yang lazim dilakukan.";
            $requiredDocs[] = 'Laporan Tindakan / Laporan Operasi / Expertise Penunjang';
        }
        if (str_starts_with($primaryCode, 'O82') && ! collect($procedureCodes)->contains(fn ($p) => str_starts_with($p, '74.'))) {
            $score += 25;
            $triggered['pending_prosedur'] = ($triggered['pending_prosedur'] ?? 0) + 25;
            $mismatches[] = ['field' => 'icd9cm_list', 'value' => $procedureCodes, 'issue' => 'Diagnosis O82 tanpa prosedur 74.x'];
        }

        // 5. Resume Medis & 6. Dokumen Penunjang
        if (! $claim->has_medical_record_attached && $severity >= 2) {
            $score += 14;
            $triggered['pending_resume_medis'] = ($triggered['pending_resume_medis'] ?? 0) + 14;
            $factors[] = "Severity Level {$severity} membutuhkan verifikasi bukti klinis komorbiditas/komplikasi di resume medis.";
            $requiredDocs[] = 'Hasil Laboratorium & Radiologi Pendukung Diagnosis Sekunder';
        }

        // 8. Kelas Rawat & 9. Data Pelayanan & 12. Episode
        if ($claim->jenis_pelayanan === 'RI' && ! in_array((string) $claim->kelas_rawat, ['1', '2', '3', 'VIP'], true)) {
            $score += 15;
            $triggered['pending_kelas_rawat'] = 15;
            $factors[] = 'Kelas rawat inap tidak standar atau kosong.';
        }
        if (blank($claim->service_date) || ($claim->admission_date && $claim->discharge_date && $claim->discharge_date->lt($claim->admission_date))) {
            $score += 25;
            $triggered['pending_data_pelayanan'] = 25;
            $triggered['pending_ketidaksesuaian_episode'] = 20;
            $factors[] = 'Tanggal masuk/keluar pelayanan tidak lengkap atau tidak konsisten.';
            $mismatches[] = ['field' => 'dates', 'value' => [optional($claim->admission_date)->format('Y-m-d'), optional($claim->discharge_date)->format('Y-m-d')], 'issue' => 'Tanggal pulang lebih awal dari tanggal masuk'];
        }
        if ($claim->jenis_pelayanan === 'RI' && $claim->los_days === 1 && $severity >= 2) {
            $score += 15;
            $triggered['pending_ketidaksesuaian_episode'] = ($triggered['pending_ketidaksesuaian_episode'] ?? 0) + 15;
            $factors[] = 'Rawat inap 1 hari dengan Severity >= II berisiko dievaluasi kesesuaian indikasi rawat inap/episode.';
        }

        // 10. Grouping INA-CBG
        if (blank($claim->inacbg_code)) {
            $score += 28;
            $triggered['pending_grouping_inacbg'] = 28;
            $factors[] = 'Kode grouping INA-CBG belum terbentuk.';
        } elseif ($severity === 3 && ! ($analysisResult['has_mcc'] ?? false) && $claim->jenis_pelayanan === 'RI') {
            $score += 18;
            $triggered['pending_grouping_inacbg'] = ($triggered['pending_grouping_inacbg'] ?? 0) + 18;
            $factors[] = 'Severity III tanpa kode MCC terverifikasi berisiko pending grouping/koding.';
        }

        // 11. Duplikasi klaim
        if ($isDuplicateInBatch) {
            $score += 35;
            $triggered['pending_duplikasi_klaim'] = 35;
            $factors[] = 'Nomor SEP terdeteksi ganda dalam batch TXT yang diupload.';
            $mismatches[] = ['field' => 'no_sep', 'value' => $claim->no_sep, 'issue' => 'Duplikasi Nomor SEP pada batch'];
        }

        // If actual pending from TXT, reflect high attention while clearly separating from prediction
        if ($isActualPending && filled($claim->pending_actual_reason)) {
            $score = max($score, 75);
            $factors[] = 'PENDING AKTUAL (dari TXT): '.$claim->pending_actual_reason;
        }

        $score = max(0, min(100, $score));
        $riskCategory = $this->scoreToCategory($score);
        switch ($riskCategory) {
            case 'SANGAT_TINGGI':
                $priority = 'KRITIS';
                break;
            case 'TINGGI':
                $priority = 'TINGGI';
                break;
            case 'SEDANG':
                $priority = 'SEDANG';
                break;
            default:
                $priority = 'RENDAH';
                break;
        }

        arsort($triggered);
        $primaryPendingType = array_key_first($triggered) ?? 'pending_resume_medis';

        $requiredDocs = array_values(array_unique($requiredDocs));
        $verificationLabel = $claim->has_medical_record_attached
            ? 'TERVERIFIKASI BERKAS MEDIS'
            : 'PERLU VERIFIKASI REKAM MEDIS';

        $prevention = $this->buildPreventionText($riskCategory, $isActualPending, $primaryPendingType, $requiredDocs);

        $aiSummary = $isActualPending
            ? "Status TXT menunjukkan PENDING AKTUAL. Prediksi risiko kelengkapan tambahan: {$score}/100 ({$riskCategory}). Status dokumen: {$verificationLabel}."
            : "Prediksi AI risiko pending: {$score}/100 ({$riskCategory}) — BUKAN pending aktual. {$verificationLabel} sebelum klaim dikirim/diselesaikan.";

        return ClaimRiskAssessment::create([
            'claim_id' => $claim->id,
            'import_id' => $claim->import_id,
            'pending_risk_score' => $score,
            'risk_category' => $riskCategory,
            'is_actual_pending' => $isActualPending,
            'verification_label' => $verificationLabel,
            'primary_pending_type' => $primaryPendingType,
            'risk_categories_triggered' => array_keys($triggered),
            'risk_factors' => $factors ?: ['Tidak ada anomali mayor pada struktur TXT; tetap lakukan verifikasi standar resume medis.'],
            'mismatched_data' => $mismatches,
            'required_documents' => $requiredDocs,
            'prevention_recommendation' => $prevention,
            'priority' => $priority,
            'ai_summary' => $aiSummary,
        ]);
    }

    public function scoreToCategory(int $score): string
    {
        switch (true) {
            case $score >= 81:
                return 'SANGAT_TINGGI';
            case $score >= 61:
                return 'TINGGI';
            case $score >= 31:
                return 'SEDANG';
            default:
                return 'RENDAH';
        }
    }

    protected function buildPreventionText(string $category, bool $isActualPending, string $primaryType, array $docs): string
    {
        $typeLabel = self::CATEGORIES[$primaryType] ?? $primaryType;
        $docList = implode(', ', array_slice($docs, 0, 4));

        if ($isActualPending) {
            return "Klaim berstatus PENDING AKTUAL. Segera lengkapi klarifikasi pada aspek {$typeLabel} dan lampirkan dokumen: {$docList}.";
        }

        if (in_array($category, ['TINGGI', 'SANGAT_TINGGI'], true)) {
            return "Lakukan audit pra-pengajuan oleh Verifikator Internal & Coder fokus pada {$typeLabel}. Pastikan kelengkapan: {$docList}.";
        }

        return "Lakukan pengecekan rutin kelengkapan {$docList} sebelum pengajuan kolektif ke BPJS.";
    }
}
