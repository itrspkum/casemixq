<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use App\Models\ClaimPurification;
use App\Models\PurificationHoliday;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PurificationService
{
    /**
     * Evaluasi kebersihan seluruh klaim aktif sebelum diajukan ke BPJS.
     *
     * @return array{total: int, clean: int, needs_fix: int, high_risk: int, duplicates: int, incomplete: int, holidays: int}
     */
    public function evaluateAll(): array
    {
        $claims = CasemixClaim::with(['recommendations', 'purification'])->get();
        if ($claims->isEmpty()) {
            return [
                'total' => 0,
                'clean' => 0,
                'needs_fix' => 0,
                'high_risk' => 0,
                'duplicates' => 0,
                'incomplete' => 0,
                'holidays' => 0,
            ];
        }

        $holidaysByDate = PurificationHoliday::where('is_active', true)
            ->get()
            ->keyBy(fn (PurificationHoliday $h) => $h->holiday_date->format('Y-m-d'));

        $saturdayIsHoliday = SystemSetting::getValue('purification_saturday_holiday', '0') === '1';
        $hasPoliColumnInDataset = $claims->contains(fn (CasemixClaim $c) => filled($c->poli_name));

        // Hitung frekuensi No SEP dan kombinasi pasien+tanggal+jenis+diagnosis untuk deteksi duplikasi
        $sepCounts = $claims
            ->map(fn (CasemixClaim $c) => strtoupper(trim((string) $c->no_sep)))
            ->filter()
            ->countBy();

        $dailySignatureCounts = $claims
            ->map(function (CasemixClaim $c) {
                $idKey = $c->no_peserta_hash ?: $c->patient_mrn_hash;
                if (! $idKey || ! $c->service_date || ! $c->primary_icd10) {
                    return null;
                }

                return $idKey.'|'.$c->service_date->format('Y-m-d').'|'.strtoupper((string) $c->jenis_pelayanan).'|'.strtoupper((string) $c->primary_icd10);
            })
            ->filter()
            ->countBy();

        $summary = [
            'total' => 0,
            'clean' => 0,
            'needs_fix' => 0,
            'high_risk' => 0,
            'duplicates' => 0,
            'incomplete' => 0,
            'holidays' => 0,
        ];

        DB::transaction(function () use ($claims, $holidaysByDate, $saturdayIsHoliday, $hasPoliColumnInDataset, $sepCounts, $dailySignatureCounts, &$summary) {
            foreach ($claims as $claim) {
                $existing = $claim->purification;
                $eval = $this->evaluateSingleClaim($claim, $holidaysByDate, $saturdayIsHoliday, $hasPoliColumnInDataset, $sepCounts, $dailySignatureCounts);

                ClaimPurification::updateOrCreate(
                    ['claim_id' => $claim->id],
                    [
                        'import_id' => $claim->import_id,
                        'no_sep' => $claim->no_sep,
                        'sep_issue_date' => $eval['sep_issue_date'],
                        'cleanliness_score' => $eval['cleanliness_score'],
                        'purification_status' => $eval['purification_status'],
                        'is_duplicate' => $eval['is_duplicate'],
                        'duplicate_type' => $eval['duplicate_type'],
                        'is_incomplete' => $eval['is_incomplete'],
                        'missing_items' => $eval['missing_items'],
                        'is_holiday_sep' => $eval['is_holiday_sep'],
                        'holiday_type' => $eval['holiday_type'],
                        'holiday_name' => $eval['holiday_name'],
                        'issues' => $eval['issues'],
                        'recommendations' => $eval['recommendations'],
                        'followup_status' => optional($existing)->followup_status ?? 'belum_diperiksa',
                        'verifier_name' => optional($existing)->verifier_name,
                        'verified_at' => optional($existing)->verified_at,
                        'verifier_notes' => optional($existing)->verifier_notes,
                    ]
                );

                $summary['total']++;
                if ($eval['purification_status'] === 'BERSIH') {
                    $summary['clean']++;
                } elseif ($eval['purification_status'] === 'PERLU_PERBAIKAN') {
                    $summary['needs_fix']++;
                } else {
                    $summary['high_risk']++;
                }
                if ($eval['is_duplicate']) {
                    $summary['duplicates']++;
                }
                if ($eval['is_incomplete']) {
                    $summary['incomplete']++;
                }
                if ($eval['is_holiday_sep']) {
                    $summary['holidays']++;
                }
            }
        });

        return $summary;
    }

    protected function evaluateSingleClaim(
        CasemixClaim $claim,
        $holidaysByDate,
        bool $saturdayIsHoliday,
        bool $hasPoliColumnInDataset,
        $sepCounts,
        $dailySignatureCounts
    ): array {
        $score = 100;
        $issues = [];
        $recommendations = [];

        // 1. Cek Duplikasi
        $isDuplicate = false;
        $duplicateType = null;
        $normSep = strtoupper(trim((string) $claim->no_sep));

        if ($normSep !== '' && ($sepCounts->get($normSep, 0) > 1)) {
            $isDuplicate = true;
            $duplicateType = 'duplikat_no_sep';
            $score -= 45;
            $issues[] = "Duplikasi Nomor SEP: {$claim->no_sep} muncul {$sepCounts->get($normSep)} kali dalam berkas pengajuan.";
            $recommendations[] = 'Hapus atau validasi baris SEP ganda sebelum pengajuan klaim ke BPJS.';
        } else {
            $idKey = $claim->no_peserta_hash ?: $claim->patient_mrn_hash;
            if ($idKey && $claim->service_date && $claim->primary_icd10) {
                $sig = $idKey.'|'.$claim->service_date->format('Y-m-d').'|'.strtoupper((string) $claim->jenis_pelayanan).'|'.strtoupper((string) $claim->primary_icd10);
                if ($dailySignatureCounts->get($sig, 0) > 1) {
                    $isDuplicate = true;
                    $duplicateType = 'potensi_klaim_ganda_harian';
                    $score -= 35;
                    $issues[] = 'Potensi klaim ganda pada tanggal pelayanan, pasien, jenis layanan, dan diagnosis utama yang sama (dengan No. SEP berbeda).';
                    $recommendations[] = 'Periksa apakah terdapat penerbitan SEP ganda pada hari yang sama di VClaim / SIMRS.';
                }
            }
        }

        // 2. Cek Kelengkapan Berkas & Data
        $missingItems = [];
        if (blank($claim->no_peserta_hash)) {
            $missingItems[] = 'Nomor Kartu BPJS';
            $score -= 20;
        }
        if (blank($claim->patient_mrn_hash)) {
            $missingItems[] = 'Nomor Rekam Medis (No. RM)';
            $score -= 10;
        }
        if ($claim->service_date === null) {
            $missingItems[] = 'Tanggal Pelayanan';
            $score -= 20;
        }
        if ($claim->admission_date && $claim->discharge_date && $claim->discharge_date->lt($claim->admission_date)) {
            $missingItems[] = 'Tanggal Keluar lebih awal dari Tanggal Masuk (inkonsistensi tanggal)';
            $score -= 25;
        }
        if (! in_array($claim->jenis_pelayanan, ['RI', 'RJ'], true)) {
            $missingItems[] = 'Jenis Pelayanan (RI/RJ)';
            $score -= 20;
        }
        if ($claim->jenis_pelayanan === 'RJ' && blank($claim->poli_name) && ($hasPoliColumnInDataset || blank($claim->dpjp_name))) {
            $missingItems[] = 'Nama Poli / Unit Rawat Jalan';
            $score -= 10;
        }
        if (blank($claim->dpjp_name)) {
            $missingItems[] = 'Nama Dokter DPJP';
            $score -= 10;
        }
        if (blank($claim->primary_icd10)) {
            $missingItems[] = 'Kode Diagnosis Utama ICD-10';
            $score -= 25;
        }
        if (blank($claim->inacbg_code)) {
            $missingItems[] = 'Kode Grouping INA-CBG';
            $score -= 20;
        }
        if ((float) $claim->tarif_inacbg <= 0) {
            $missingItems[] = 'Tarif INA-CBG (Rp 0 / kosong)';
            $score -= 15;
        }
        if ((float) $claim->tarif_rs <= 0) {
            $missingItems[] = 'Tarif Billing Rumah Sakit (Rp 0 / kosong)';
            $score -= 10;
        }
        if ($claim->claim_status === 'pending_actual' || filled($claim->pending_actual_reason)) {
            $missingItems[] = 'Berkas Pending Aktual'.($claim->pending_actual_reason ? ': '.$claim->pending_actual_reason : '');
            $score -= 25;
        }

        $isIncomplete = ! empty($missingItems);
        if ($isIncomplete) {
            $issues[] = 'Ketidaklengkapan data/berkas: '.implode(', ', $missingItems).'.';
            $recommendations[] = 'Lengkapi elemen data dan dokumen medis terkait di SIMRS/E-Klaim sebelum pengajuan.';
        }

        // 3. Cek SEP Terbit di Hari Libur
        $sepIssueDate = $claim->sep_date ?? $claim->service_date ?? $claim->admission_date;
        $isHolidaySep = false;
        $holidayType = null;
        $holidayName = null;

        if ($sepIssueDate !== null) {
            $dateStr = $sepIssueDate->format('Y-m-d');
            /** @var PurificationHoliday|null $holidayRecord */
            $holidayRecord = $holidaysByDate->get($dateStr);
            $isSunday = $sepIssueDate->isSunday();
            $isSaturday = $sepIssueDate->isSaturday();

            $names = [];
            if ($holidayRecord) {
                $isHolidaySep = true;
                $holidayType = $holidayRecord->category === 'khusus_rs' ? 'hari_libur_khusus_rs' : 'hari_libur_nasional';
                $names[] = $holidayRecord->name;
            }
            if ($isSunday) {
                $isHolidaySep = true;
                $holidayType = $holidayType ?? 'minggu';
                $names[] = 'Hari Minggu';
            } elseif ($saturdayIsHoliday && $isSaturday) {
                $isHolidaySep = true;
                $holidayType = $holidayType ?? 'sabtu';
                $names[] = 'Hari Sabtu (Libur Poli)';
            }

            if ($isHolidaySep) {
                $holidayName = implode(' / ', $names);
                $poliLower = mb_strtolower((string) $claim->poli_name);
                $isEmergencyOrSpecialUnit = str_contains($poliLower, 'igd')
                    || str_contains($poliLower, 'ugd')
                    || str_contains($poliLower, 'darurat')
                    || str_contains($poliLower, 'hemodialisis')
                    || str_contains($poliLower, 'hd');

                if ($claim->jenis_pelayanan === 'RJ' && ! $isEmergencyOrSpecialUnit) {
                    $score -= 35;
                    $issues[] = "SEP Rawat Jalan terbit pada hari libur ({$holidayName}, {$sepIssueDate->format('d/m/Y')}) di {$claim->poli_name}.";
                    $recommendations[] = 'Verifikasi apakah pelayanan dilakukan di IGD/layanan khusus hari libur atau terjadi kesalahan tanggal SEP sebelum pengajuan klaim.';
                } else {
                    $score -= 20;
                    $issues[] = "SEP terbit pada hari libur ({$holidayName}, {$sepIssueDate->format('d/m/Y')}).";
                    $recommendations[] = 'Pastikan lampiran bukti triase IGD, surat masuk darurat/cito, atau bukti pelayanan hari libur lengkap dalam berkas klaim.';
                }
            }
        }

        $score = max(0, min(100, $score));

        if ($isDuplicate || $score < 50) {
            $status = 'TIDAK_LAYAK_AJU';
        } elseif ($isIncomplete || $isHolidaySep || $score < 100) {
            $status = 'PERLU_PERBAIKAN';
        } else {
            $status = 'BERSIH';
            $recommendations[] = 'Berkas bersih dan memenuhi seluruh parameter skrining awal (non-duplikat, lengkap, bukan SEP hari libur).';
        }

        return [
            'sep_issue_date' => optional($sepIssueDate)->format('Y-m-d'),
            'cleanliness_score' => $score,
            'purification_status' => $status,
            'is_duplicate' => $isDuplicate,
            'duplicate_type' => $duplicateType,
            'is_incomplete' => $isIncomplete,
            'missing_items' => $missingItems,
            'is_holiday_sep' => $isHolidaySep,
            'holiday_type' => $holidayType,
            'holiday_name' => $holidayName,
            'issues' => $issues,
            'recommendations' => $recommendations,
        ];
    }
}
