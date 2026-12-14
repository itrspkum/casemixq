<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use App\Models\CasemixImport;
use App\Models\FragmentationEpisode;
use App\Models\FragmentationNotification;
use App\Models\FragmentationVisit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FragmentationDetectionService
{
    protected FragmentationDayCalculator $calculator;
    protected FragmentationAiService $aiService;

    public function __construct(FragmentationDayCalculator $calculator, FragmentationAiService $aiService)
    {
        $this->calculator = $calculator;
        $this->aiService = $aiService;
    }

    /**
     * Evaluasi deteksi fragmentasi setelah sebuah batch TXT diimpor.
     * Hanya mengevaluasi pasien/identitas yang terdampak agar efisien untuk puluhan ribu data.
     *
     * @return array{evaluated_claims: int, episodes_red: int, episodes_yellow: int, episodes_green: int, visits_red: int}
     */
    public function evaluateForImport(CasemixImport $import, bool $createNotification = true): array
    {
        $importClaims = CasemixClaim::where('import_id', $import->id)->get();
        if ($importClaims->isEmpty()) {
            return [
                'evaluated_claims' => 0,
                'episodes_red' => 0,
                'episodes_yellow' => 0,
                'episodes_green' => 0,
                'visits_red' => 0,
            ];
        }

        $identityKeys = [];
        $standaloneClaims = [];

        foreach ($importClaims as $claim) {
            if ($claim->jenis_pelayanan === 'RI') {
                continue;
            }

            $identity = $this->resolvePatientIdentityKey($claim);
            if ($identity === null || blank($claim->hospital_code)) {
                $standaloneClaims[] = $claim;
                continue;
            }

            $identityKeys[$identity.'|'.strtoupper((string) $claim->hospital_code)] = [
                'identity_key' => $identity,
                'hospital_code' => strtoupper((string) $claim->hospital_code),
            ];
        }

        $summary = [
            'evaluated_claims' => 0,
            'episodes_red' => 0,
            'episodes_yellow' => 0,
            'episodes_green' => 0,
            'visits_red' => 0,
        ];

        // Proses klaim tidak lengkap tanpa identitas/RS
        foreach ($standaloneClaims as $claim) {
            $res = $this->processIncompleteClaim($claim);
            $summary['evaluated_claims']++;
            $summary['episodes_yellow'] += $res['episodes_yellow'];
        }

        // Proses setiap grup (pasien + RS) secara menyeluruh lintas batch
        foreach ($identityKeys as $group) {
            $res = $this->evaluatePatientHospitalGroup($group['identity_key'], $group['hospital_code']);
            $summary['evaluated_claims'] += $res['evaluated_claims'];
            $summary['episodes_red'] += $res['episodes_red'];
            $summary['episodes_yellow'] += $res['episodes_yellow'];
            $summary['episodes_green'] += $res['episodes_green'];
            $summary['visits_red'] += $res['visits_red'];
        }

        // Hitung indikasi baru khusus dari batch ini untuk notifikasi
        $batchRedVisits = FragmentationVisit::where('import_id', $import->id)
            ->where('status_color', 'red')
            ->count();
        $batchRedEpisodes = FragmentationVisit::where('import_id', $import->id)
            ->where('status_color', 'red')
            ->distinct('episode_id')
            ->count('episode_id');
        $batchYellowVisits = FragmentationVisit::where('import_id', $import->id)
            ->where('status_color', 'yellow')
            ->count();

        if ($createNotification && ($batchRedVisits > 0 || $batchYellowVisits > 0)) {
            FragmentationNotification::create([
                'import_id' => $import->id,
                'title' => 'PERINGATAN KLAIM FRAGMENTASI!',
                'message' => $batchRedVisits > 0
                    ? 'Ditemukan pasien dengan kunjungan rawat jalan berulang dalam rentang ≤ 7 hari dengan diagnosis utama yang sama. Terdapat potensi risiko pengajuan klaim terpisah. Mohon dilakukan pemeriksaan oleh petugas Casemix.'
                    : "Ditemukan {$batchYellowVisits} kunjungan rawat jalan baru yang memerlukan verifikasi manual / kelengkapan data oleh petugas Casemix.",
                'indicated_patients_count' => $batchRedEpisodes,
                'indicated_visits_count' => $batchRedVisits,
                'verification_needed_count' => $batchYellowVisits,
                'is_read' => false,
            ]);
        }

        return $summary;
    }

    /**
     * Evaluasi ulang seluruh klaim Rawat Jalan di database.
     */
    public function rebuildAll(): array
    {
        $groups = CasemixClaim::query()
            ->where(function ($q) {
                $q->where('jenis_pelayanan', 'RJ')
                    ->orWhereNull('jenis_pelayanan')
                    ->orWhere('jenis_pelayanan', '');
            })
            ->get()
            ->groupBy(function (CasemixClaim $claim) {
                $idKey = $this->resolvePatientIdentityKey($claim);
                if ($idKey === null || blank($claim->hospital_code)) {
                    return 'INCOMPLETE_CLAIM_'.$claim->id;
                }

                return $idKey.'|'.strtoupper((string) $claim->hospital_code);
            });

        $summary = [
            'evaluated_claims' => 0,
            'episodes_red' => 0,
            'episodes_yellow' => 0,
            'episodes_green' => 0,
            'visits_red' => 0,
        ];

        foreach ($groups as $key => $claims) {
            if (str_starts_with($key, 'INCOMPLETE_CLAIM_')) {
                foreach ($claims as $c) {
                    $res = $this->processIncompleteClaim($c);
                    $summary['evaluated_claims']++;
                    $summary['episodes_yellow'] += $res['episodes_yellow'];
                }
                continue;
            }

            [$idKey, $hospCode] = explode('|', $key, 2);
            $res = $this->evaluatePatientHospitalGroup($idKey, $hospCode);
            $summary['evaluated_claims'] += $res['evaluated_claims'];
            $summary['episodes_red'] += $res['episodes_red'];
            $summary['episodes_yellow'] += $res['episodes_yellow'];
            $summary['episodes_green'] += $res['episodes_green'];
            $summary['visits_red'] += $res['visits_red'];
        }

        return $summary;
    }

    /**
     * Evaluasi seluruh kunjungan Rawat Jalan milik satu pasien pada satu rumah sakit.
     */
    public function evaluatePatientHospitalGroup(string $identityKey, string $hospitalCode): array
    {
        $claims = $this->queryClaimsForPatientHospital($identityKey, $hospitalCode);
        if ($claims->isEmpty()) {
            return ['evaluated_claims' => 0, 'episodes_red' => 0, 'episodes_yellow' => 0, 'episodes_green' => 0, 'visits_red' => 0];
        }

        // Preserve existing episode follow-up metadata keyed by episode_code
        $existingEpisodes = FragmentationEpisode::where('patient_identity_key', $identityKey)
            ->where('hospital_code', $hospitalCode)
            ->get()
            ->keyBy('episode_code');

        $rmHashes = $claims->pluck('patient_mrn_hash')->filter()->unique()->values();
        $hasRmMismatch = $rmHashes->count() > 1;

        // Pisahkan klaim yang data wajibnya lengkap vs tidak lengkap & deduplikasi No SEP
        $completeClaims = collect();
        $incompleteClaims = collect();
        $duplicateClaims = collect();
        $seenSeps = [];

        foreach ($claims as $claim) {
            $missing = $this->detectMissingFields($claim);
            $normSep = strtoupper(trim((string) $claim->no_sep));

            if ($normSep !== '' && isset($seenSeps[$normSep])) {
                $duplicateClaims->push($claim);
                continue;
            }
            if ($normSep !== '') {
                $seenSeps[$normSep] = true;
            }

            if (! empty($missing)) {
                $incompleteClaims->push(['claim' => $claim, 'missing' => $missing]);
            } else {
                $completeClaims->push($claim);
            }
        }

        $visitPayloads = [];
        $episodeSpecs = [];

        // 1. Proses kunjungan tidak lengkap (KUNING)
        foreach ($incompleteClaims as $item) {
            /** @var CasemixClaim $claim */
            $claim = $item['claim'];
            $missing = $item['missing'];
            $epCode = $this->buildEpisodeCode($identityKey, $hospitalCode, $claim->primary_icd10 ?: 'NONE', optional($claim->service_date)->format('Y-m-d') ?? 'NODATE', 'INCOMPLETE_'.$claim->id);

            $episodeSpecs[$epCode] = [
                'episode_code' => $epCode,
                'claims' => collect([$claim]),
                'severity_status' => 'yellow',
                'detection_label' => 'DATA TIDAK LENGKAP',
                'primary_icd10' => $claim->primary_icd10,
                'primary_icd10_desc' => $claim->primary_icd10_desc,
                'min_gap_days' => null,
                'max_gap_days' => null,
                'risk_score' => 45,
                'bpjs_context' => $this->buildBpjsContext(collect([$claim]), $hasRmMismatch),
            ];

            $visitPayloads[$claim->id] = [
                'episode_code' => $epCode,
                'claim' => $claim,
                'previous_claim' => null,
                'days_since_previous' => null,
                'days_from_first' => null,
                'status_color' => 'yellow',
                'detection_category' => 'data_tidak_lengkap',
                'detection_reason' => 'Data kunjungan tidak lengkap ('.implode(', ', $missing).'). Tidak dapat dibuat kesimpulan otomatis.',
                'missing_fields' => $missing,
                'is_duplicate_sep' => false,
            ];
        }

        // 2. Proses kunjungan duplikat SEP (KUNING — tidak dihitung sebagai fragmentasi)
        foreach ($duplicateClaims as $claim) {
            $epCode = $this->buildEpisodeCode($identityKey, $hospitalCode, $claim->primary_icd10 ?: 'NONE', optional($claim->service_date)->format('Y-m-d') ?? 'NODATE', 'DUP_'.$claim->id);
            $episodeSpecs[$epCode] = [
                'episode_code' => $epCode,
                'claims' => collect([$claim]),
                'severity_status' => 'yellow',
                'detection_label' => 'PERLU ANALISIS MANUAL',
                'primary_icd10' => $claim->primary_icd10,
                'primary_icd10_desc' => $claim->primary_icd10_desc,
                'min_gap_days' => null,
                'max_gap_days' => null,
                'risk_score' => 40,
                'bpjs_context' => ['exceptions' => ['Duplikasi Nomor SEP terdeteksi lintas/dalam file upload'], 'rm_mismatch' => $hasRmMismatch],
            ];

            $visitPayloads[$claim->id] = [
                'episode_code' => $epCode,
                'claim' => $claim,
                'previous_claim' => null,
                'days_since_previous' => null,
                'days_from_first' => null,
                'status_color' => 'yellow',
                'detection_category' => 'duplikat_sep',
                'detection_reason' => "Nomor SEP {$claim->no_sep} terdeteksi duplikat dengan kunjungan yang sudah tercatat. Tidak dihitung sebagai kunjungan berulang fragmentasi; mohon verifikasi data upload.",
                'missing_fields' => [],
                'is_duplicate_sep' => true,
            ];
        }

        // 3. Evaluasi kunjungan lengkap berdasarkan diagnosis utama ICD-10 yang sama (MERAH <= 7 hari)
        $claimsInRedChain = [];
        $byDiagnosis = $completeClaims->groupBy(fn (CasemixClaim $c) => strtoupper((string) $c->primary_icd10));

        foreach ($byDiagnosis as $dxCode => $dxClaims) {
            $ordered = $dxClaims->sortBy(fn (CasemixClaim $c) => $c->service_date->format('Y-m-d').'-'.str_pad((string) $c->id, 10, '0', STR_PAD_LEFT))->values();
            $count = $ordered->count();

            // Bangun connected chains dimana gap berturut-turut <= 7 hari
            $chains = [];
            $currentChain = [$ordered[0]];
            $gapsInChain = [];

            for ($i = 1; $i < $count; $i++) {
                $prev = $ordered[$i - 1];
                $curr = $ordered[$i];
                $gap = $this->calculator->diffCalendarDays($prev->service_date, $curr->service_date);

                if ($this->calculator->isWithinSevenDays($gap)) {
                    $currentChain[] = $curr;
                    $gapsInChain[] = $gap;
                } else {
                    $chains[] = ['claims' => $currentChain, 'gaps' => $gapsInChain];
                    $currentChain = [$curr];
                    $gapsInChain = [];
                }
            }
            $chains[] = ['claims' => $currentChain, 'gaps' => $gapsInChain];

            // Tetapkan payload untuk tiap chain dengan >= 2 kunjungan (MERAH!)
            $lastChainClaim = null;
            foreach ($chains as $chain) {
                $chainClaims = $chain['claims'];
                $chainGaps = $chain['gaps'];

                if (count($chainClaims) >= 2) {
                    $first = $chainClaims[0];
                    $minGap = min($chainGaps);
                    $maxGap = max($chainGaps);
                    $epCode = $this->buildEpisodeCode($identityKey, $hospitalCode, $dxCode, $first->service_date->format('Y-m-d'), 'RED');
                    $chainCollection = collect($chainClaims);

                    $episodeSpecs[$epCode] = [
                        'episode_code' => $epCode,
                        'claims' => $chainCollection,
                        'severity_status' => 'red',
                        'detection_label' => 'INDIKASI FRAGMENTASI',
                        'primary_icd10' => $dxCode,
                        'primary_icd10_desc' => $first->primary_icd10_desc,
                        'min_gap_days' => $minGap,
                        'max_gap_days' => $maxGap,
                        'risk_score' => $minGap <= 3 ? 92 : 78,
                        'bpjs_context' => $this->buildBpjsContext($chainCollection, $hasRmMismatch),
                    ];

                    foreach ($chainClaims as $idx => $c) {
                        $claimsInRedChain[$c->id] = true;
                        $prevClaim = $idx > 0 ? $chainClaims[$idx - 1] : $lastChainClaim;
                        $gapPrev = $prevClaim ? $this->calculator->diffCalendarDays($prevClaim->service_date, $c->service_date) : null;
                        $gapFirst = $idx > 0 ? $this->calculator->diffCalendarDays($first->service_date, $c->service_date) : 0;

                        if ($idx === 0) {
                            $nextGap = $chainGaps[0];
                            $cat = $nextGap <= 3 ? 'indikasi_kuat_1_3' : 'indikasi_kuat_4_7';
                            $reason = "Kunjungan awal dari rangkaian ".count($chainClaims)." kunjungan Rawat Jalan diagnosis {$dxCode} yang berulang dalam {$nextGap} hari di {$c->hospital_name}.";
                        } else {
                            $cat = $gapPrev <= 3 ? 'indikasi_kuat_1_3' : 'indikasi_kuat_4_7';
                            $reason = "Kunjungan berulang ke-".($idx + 1)." dengan diagnosis sama ({$dxCode}) di {$c->hospital_name}, selisih {$gapPrev} hari dari SEP {$prevClaim->no_sep}"
                                .($idx > 1 ? " ({$gapFirst} hari dari kunjungan pertama rangkaian)." : '.');
                        }

                        if ($hasRmMismatch) {
                            $reason .= ' Catatan: Ditemukan perbedaan No. RM pada No. BPJS yang sama — wajib verifikasi identitas.';
                        }

                        $visitPayloads[$c->id] = [
                            'episode_code' => $epCode,
                            'claim' => $c,
                            'previous_claim' => $prevClaim,
                            'days_since_previous' => $gapPrev,
                            'days_from_first' => $gapFirst,
                            'status_color' => 'red',
                            'detection_category' => $cat,
                            'detection_reason' => $reason,
                            'missing_fields' => [],
                            'is_duplicate_sep' => false,
                        ];
                    }
                }

                $lastChainClaim = end($chainClaims) ?: $lastChainClaim;
            }
        }

        // 4. Evaluasi kunjungan lengkap yang belum masuk rantai MERAH:
        //    Cek apakah berdekatan <= 7 hari dengan kunjungan diagnosis BERBEDA (Pasien C -> KUNING) atau > 7 hari / tunggal (HIJAU).
        $allOrdered = $completeClaims->sortBy(fn (CasemixClaim $c) => $c->service_date->format('Y-m-d').'-'.str_pad((string) $c->id, 10, '0', STR_PAD_LEFT))->values();

        // Kumpulkan kunjungan non-red yang berjarak <= 7 hari lintas diagnosis
        $crossDxNearClaims = [];
        $nAll = $allOrdered->count();
        for ($i = 0; $i < $nAll; $i++) {
            $curr = $allOrdered[$i];
            if (isset($claimsInRedChain[$curr->id])) {
                continue;
            }
            for ($j = 0; $j < $nAll; $j++) {
                if ($i === $j) {
                    continue;
                }
                $other = $allOrdered[$j];
                if (strtoupper((string) $curr->primary_icd10) === strtoupper((string) $other->primary_icd10)) {
                    continue;
                }
                $diffAbs = abs((int) $this->calculator->diffCalendarDays($other->service_date, $curr->service_date));
                if ($diffAbs <= 7) {
                    $crossDxNearClaims[$curr->id] = [
                        'other' => $other,
                        'gap' => $diffAbs,
                    ];
                    break;
                }
            }
        }

        // Gabungkan Pasien C (beda diagnosis dalam <= 7 hari) menjadi episode KUNING per rangkaian kronologis
        if (! empty($crossDxNearClaims)) {
            $crossGroup = $allOrdered->filter(fn (CasemixClaim $c) => isset($crossDxNearClaims[$c->id]) || (isset($claimsInRedChain[$c->id]) === false && $allOrdered->contains(function ($o) use ($c, $crossDxNearClaims) {
                return isset($crossDxNearClaims[$o->id]) && $crossDxNearClaims[$o->id]['other']->id === $c->id;
            })))->values();

            if ($crossGroup->isNotEmpty()) {
                $firstCross = $crossGroup->first();
                $epCode = $this->buildEpisodeCode($identityKey, $hospitalCode, 'MULTI_DX', $firstCross->service_date->format('Y-m-d'), 'YELLOW_DX');
                $crossGaps = [];

                for ($k = 1; $k < $crossGroup->count(); $k++) {
                    $g = $this->calculator->diffCalendarDays($crossGroup[$k - 1]->service_date, $crossGroup[$k]->service_date);
                    if ($g !== null) {
                        $crossGaps[] = $g;
                    }
                }

                $episodeSpecs[$epCode] = [
                    'episode_code' => $epCode,
                    'claims' => $crossGroup,
                    'severity_status' => 'yellow',
                    'detection_label' => 'PERLU ANALISIS MANUAL',
                    'primary_icd10' => $crossGroup->pluck('primary_icd10')->filter()->unique()->implode(','),
                    'primary_icd10_desc' => 'Diagnosis berbeda antar kunjungan dalam ≤ 7 hari',
                    'min_gap_days' => ! empty($crossGaps) ? min($crossGaps) : null,
                    'max_gap_days' => ! empty($crossGaps) ? max($crossGaps) : null,
                    'risk_score' => 55,
                    'bpjs_context' => $this->buildBpjsContext($crossGroup, $hasRmMismatch, true),
                ];

                foreach ($crossGroup as $idx => $c) {
                    $prev = $idx > 0 ? $crossGroup[$idx - 1] : null;
                    $gapPrev = $prev ? $this->calculator->diffCalendarDays($prev->service_date, $c->service_date) : null;
                    $gapFirst = $this->calculator->diffCalendarDays($firstCross->service_date, $c->service_date);
                    $nearInfo = $crossDxNearClaims[$c->id] ?? null;

                    $reason = $nearInfo
                        ? "Pasien melakukan kunjungan Rawat Jalan berjarak {$nearInfo['gap']} hari dengan diagnosis berbeda ({$c->primary_icd10} vs {$nearInfo['other']->primary_icd10}). Status: PERLU ANALISIS MANUAL (tidak otomatis dikategorikan fragmentasi karena diagnosis berbeda)."
                        : "Bagian dari rangkaian kunjungan berjarak ≤ 7 hari dengan diagnosis berbeda. Perlu analisis manual.";

                    $visitPayloads[$c->id] = [
                        'episode_code' => $epCode,
                        'claim' => $c,
                        'previous_claim' => $prev,
                        'days_since_previous' => $gapPrev,
                        'days_from_first' => $gapFirst,
                        'status_color' => 'yellow',
                        'detection_category' => 'perlu_analisis_manual_beda_dx',
                        'detection_reason' => $reason,
                        'missing_fields' => [],
                        'is_duplicate_sep' => false,
                    ];
                }
            }
        }

        // 5. Sisanya yang tidak masuk MERAH maupun KUNING -> HIJAU (> 7 hari atau kunjungan tunggal)
        foreach ($byDiagnosis as $dxCode => $dxClaims) {
            $ordered = $dxClaims->sortBy(fn (CasemixClaim $c) => $c->service_date->format('Y-m-d').'-'.str_pad((string) $c->id, 10, '0', STR_PAD_LEFT))->values();
            $greenGroup = $ordered->filter(fn (CasemixClaim $c) => ! isset($visitPayloads[$c->id]))->values();
            if ($greenGroup->isEmpty()) {
                continue;
            }

            $firstGreen = $greenGroup->first();
            $epCode = $this->buildEpisodeCode($identityKey, $hospitalCode, $dxCode, $firstGreen->service_date->format('Y-m-d'), 'GREEN');
            $greenGaps = [];

            // Hitung jarak ke kunjungan sebelumnya dengan diagnosis yang sama (meskipun kunjungan sebelumnya masuk rantai merah)
            foreach ($ordered as $idx => $c) {
                if (isset($visitPayloads[$c->id])) {
                    continue;
                }
                $prevSameDx = $idx > 0 ? $ordered[$idx - 1] : null;
                $gapSameDx = $prevSameDx ? $this->calculator->diffCalendarDays($prevSameDx->service_date, $c->service_date) : null;
                if ($gapSameDx !== null) {
                    $greenGaps[] = $gapSameDx;
                }

                $category = $gapSameDx !== null ? 'tidak_terdeteksi_gt_7' : 'kunjungan_tunggal';
                $reason = $gapSameDx !== null
                    ? "Jarak kunjungan {$gapSameDx} hari (> 7 hari) dari SEP {$prevSameDx->no_sep} dengan diagnosis {$dxCode}. Tidak terdeteksi fragmentasi berdasarkan parameter 7 hari."
                    : "Kunjungan Rawat Jalan tunggal pada diagnosis {$dxCode} di {$c->hospital_name}. Tidak ditemukan indikasi fragmentasi.";

                if ($hasRmMismatch) {
                    $reason .= ' (Catatan: ditemukan variasi No. RM pada No. BPJS yang sama).';
                }

                $visitPayloads[$c->id] = [
                    'episode_code' => $epCode,
                    'claim' => $c,
                    'previous_claim' => $prevSameDx,
                    'days_since_previous' => $gapSameDx,
                    'days_from_first' => $gapSameDx,
                    'status_color' => 'green',
                    'detection_category' => $category,
                    'detection_reason' => $reason,
                    'missing_fields' => [],
                    'is_duplicate_sep' => false,
                ];
            }

            $episodeSpecs[$epCode] = [
                'episode_code' => $epCode,
                'claims' => $greenGroup,
                'severity_status' => 'green',
                'detection_label' => 'TIDAK TERDETEKSI FRAGMENTASI',
                'primary_icd10' => $dxCode,
                'primary_icd10_desc' => $firstGreen->primary_icd10_desc,
                'min_gap_days' => ! empty($greenGaps) ? min($greenGaps) : null,
                'max_gap_days' => ! empty($greenGaps) ? max($greenGaps) : null,
                'risk_score' => 10,
                'bpjs_context' => $this->buildBpjsContext($greenGroup, $hasRmMismatch),
            ];
        }

        // Persist hasil secara transaksional
        $stats = ['evaluated_claims' => 0, 'episodes_red' => 0, 'episodes_yellow' => 0, 'episodes_green' => 0, 'visits_red' => 0];

        DB::transaction(function () use ($identityKey, $hospitalCode, $claims, $episodeSpecs, $visitPayloads, $existingEpisodes, &$stats) {
            // Hapus visit lama milik grup ini agar bersih sebelum sinkronisasi ulang
            $claimIds = $claims->pluck('id')->all();
            FragmentationVisit::whereIn('claim_id', $claimIds)->delete();

            $activeEpisodeCodes = array_keys($episodeSpecs);
            FragmentationEpisode::where('patient_identity_key', $identityKey)
                ->where('hospital_code', $hospitalCode)
                ->whereNotIn('episode_code', $activeEpisodeCodes)
                ->delete();

            $savedEpisodes = [];
            foreach ($episodeSpecs as $epCode => $spec) {
                /** @var Collection<int, CasemixClaim> $epClaims */
                $epClaims = $spec['claims'];
                $rep = $epClaims->first();
                $existing = $existingEpisodes->get($epCode);

                $episode = FragmentationEpisode::updateOrCreate(
                    ['episode_code' => $epCode],
                    [
                        'patient_identity_key' => $identityKey,
                        'no_peserta_masked' => $rep->no_peserta_masked,
                        'no_peserta_hash' => $rep->no_peserta_hash,
                        'no_peserta_encrypted' => $rep->no_peserta_encrypted,
                        'patient_mrn_masked' => $rep->patient_mrn_masked,
                        'patient_mrn_hash' => $rep->patient_mrn_hash,
                        'patient_nik_masked' => $rep->patient_nik_masked,
                        'patient_nik_hash' => $rep->patient_nik_hash,
                        'patient_name_masked' => $rep->patient_name_masked,
                        'patient_name_search' => $rep->patient_name_search,
                        'patient_name_encrypted' => $rep->patient_name_encrypted,
                        'hospital_code' => $hospitalCode,
                        'hospital_name' => $rep->hospital_name ?? $hospitalCode,
                        'primary_icd10' => substr((string) $spec['primary_icd10'], 0, 20),
                        'primary_icd10_desc' => $spec['primary_icd10_desc'],
                        'first_visit_date' => $epClaims->min('service_date'),
                        'last_visit_date' => $epClaims->max('service_date'),
                        'visit_count' => $epClaims->count(),
                        'min_gap_days' => $spec['min_gap_days'],
                        'max_gap_days' => $spec['max_gap_days'],
                        'severity_status' => $spec['severity_status'],
                        'detection_label' => $spec['detection_label'],
                        'risk_score' => $spec['risk_score'],
                        'potential_pending_value' => $spec['severity_status'] === 'red' ? (float) $epClaims->sum('claim_value') : 0,
                        'verification_status' => optional($existing)->verification_status ?? 'belum_diperiksa',
                        'bpjs_context' => $spec['bpjs_context'],
                    ]
                );

                $savedEpisodes[$epCode] = $episode;

                if ($spec['severity_status'] === 'red') {
                    $stats['episodes_red']++;
                } elseif ($spec['severity_status'] === 'yellow') {
                    $stats['episodes_yellow']++;
                } else {
                    $stats['episodes_green']++;
                }
            }

            // Simpan seluruh visits terlebih dahulu agar punya ID, lalu hubungkan previous_visit_id dan generate AI
            $createdVisitsByClaimId = [];
            foreach ($visitPayloads as $claimId => $vp) {
                /** @var CasemixClaim $c */
                $c = $vp['claim'];
                $ep = $savedEpisodes[$vp['episode_code']];

                $visit = FragmentationVisit::create([
                    'episode_id' => $ep->id,
                    'claim_id' => $c->id,
                    'import_id' => $c->import_id,
                    'patient_identity_key' => $identityKey,
                    'no_sep' => $c->no_sep,
                    'no_peserta_masked' => $c->no_peserta_masked,
                    'no_peserta_hash' => $c->no_peserta_hash,
                    'patient_mrn_masked' => $c->patient_mrn_masked,
                    'patient_mrn_hash' => $c->patient_mrn_hash,
                    'patient_nik_hash' => $c->patient_nik_hash,
                    'patient_name_masked' => $c->patient_name_masked,
                    'patient_name_search' => $c->patient_name_search,
                    'patient_name_encrypted' => $c->patient_name_encrypted,
                    'hospital_code' => $hospitalCode,
                    'hospital_name' => $c->hospital_name ?? $hospitalCode,
                    'service_date' => $c->service_date,
                    'sep_date' => $c->sep_date,
                    'jenis_pelayanan' => $c->jenis_pelayanan,
                    'poli_name' => $c->poli_name,
                    'dpjp_name' => $c->dpjp_name,
                    'primary_icd10' => $c->primary_icd10,
                    'primary_icd10_desc' => $c->primary_icd10_desc,
                    'secondary_icd10_list' => $c->secondary_icd10_list,
                    'claim_value' => $c->claim_value,
                    'claim_status' => $c->claim_status,
                    'previous_visit_id' => null,
                    'previous_no_sep' => optional($vp['previous_claim'])->no_sep,
                    'previous_service_date' => optional($vp['previous_claim'])->service_date,
                    'days_since_previous' => $vp['days_since_previous'],
                    'days_from_first_in_chain' => $vp['days_from_first'],
                    'status_color' => $vp['status_color'],
                    'detection_category' => $vp['detection_category'],
                    'detection_reason' => $vp['detection_reason'],
                    'missing_fields' => $vp['missing_fields'],
                    'is_duplicate_sep' => $vp['is_duplicate_sep'],
                ]);

                $createdVisitsByClaimId[$c->id] = $visit;
                $stats['evaluated_claims']++;
                if ($vp['status_color'] === 'red') {
                    $stats['visits_red']++;
                }
            }

            foreach ($visitPayloads as $claimId => $vp) {
                if ($vp['previous_claim'] && isset($createdVisitsByClaimId[$vp['previous_claim']->id])) {
                    $createdVisitsByClaimId[$claimId]->update([
                        'previous_visit_id' => $createdVisitsByClaimId[$vp['previous_claim']->id]->id,
                    ]);
                }
            }

            // Generate AI analysis per episode
            foreach ($savedEpisodes as $epCode => $episode) {
                $epVisits = collect($createdVisitsByClaimId)->where('episode_id', $episode->id)->values();
                $aiAnalysis = $this->aiService->analyzeEpisode($episode, $epVisits, $episode->bpjs_context ?? []);
                $episode->update(['ai_analysis' => $aiAnalysis]);
            }
        });

        return $stats;
    }

    protected function processIncompleteClaim(CasemixClaim $claim): array
    {
        $missing = $this->detectMissingFields($claim);
        if (empty($missing)) {
            $missing = ['Kode/Nama Rumah Sakit atau Identitas Pasien'];
        }

        $identityKey = $this->resolvePatientIdentityKey($claim) ?? 'UNKNOWN_CLAIM_'.$claim->id;
        $hospCode = $claim->hospital_code ? strtoupper($claim->hospital_code) : null;
        $epCode = $this->buildEpisodeCode($identityKey, $hospCode ?: 'NO_HOSP', $claim->primary_icd10 ?: 'NONE', optional($claim->service_date)->format('Y-m-d') ?? 'NODATE', 'INCOMPLETE_'.$claim->id);

        DB::transaction(function () use ($claim, $missing, $identityKey, $hospCode, $epCode) {
            FragmentationVisit::where('claim_id', $claim->id)->delete();

            $existing = FragmentationEpisode::where('episode_code', $epCode)->first();
            $episode = FragmentationEpisode::updateOrCreate(
                ['episode_code' => $epCode],
                [
                    'patient_identity_key' => $identityKey,
                    'no_peserta_masked' => $claim->no_peserta_masked,
                    'no_peserta_hash' => $claim->no_peserta_hash,
                    'no_peserta_encrypted' => $claim->no_peserta_encrypted,
                    'patient_mrn_masked' => $claim->patient_mrn_masked,
                    'patient_mrn_hash' => $claim->patient_mrn_hash,
                    'patient_nik_masked' => $claim->patient_nik_masked,
                    'patient_nik_hash' => $claim->patient_nik_hash,
                    'patient_name_masked' => $claim->patient_name_masked,
                    'patient_name_search' => $claim->patient_name_search,
                    'patient_name_encrypted' => $claim->patient_name_encrypted,
                    'hospital_code' => $hospCode,
                    'hospital_name' => $claim->hospital_name ?? ($hospCode ?: 'Tidak Tersedia'),
                    'primary_icd10' => $claim->primary_icd10,
                    'primary_icd10_desc' => $claim->primary_icd10_desc,
                    'first_visit_date' => $claim->service_date,
                    'last_visit_date' => $claim->service_date,
                    'visit_count' => 1,
                    'min_gap_days' => null,
                    'max_gap_days' => null,
                    'severity_status' => 'yellow',
                    'detection_label' => 'DATA TIDAK LENGKAP',
                    'risk_score' => 45,
                    'potential_pending_value' => 0,
                    'verification_status' => optional($existing)->verification_status ?? 'belum_diperiksa',
                    'bpjs_context' => ['exceptions' => ['Data wajib tidak lengkap: '.implode(', ', $missing)]],
                ]
            );

            $visit = FragmentationVisit::create([
                'episode_id' => $episode->id,
                'claim_id' => $claim->id,
                'import_id' => $claim->import_id,
                'patient_identity_key' => $identityKey,
                'no_sep' => $claim->no_sep,
                'no_peserta_masked' => $claim->no_peserta_masked,
                'no_peserta_hash' => $claim->no_peserta_hash,
                'patient_mrn_masked' => $claim->patient_mrn_masked,
                'patient_mrn_hash' => $claim->patient_mrn_hash,
                'patient_nik_hash' => $claim->patient_nik_hash,
                'patient_name_masked' => $claim->patient_name_masked,
                'patient_name_search' => $claim->patient_name_search,
                'patient_name_encrypted' => $claim->patient_name_encrypted,
                'hospital_code' => $hospCode,
                'hospital_name' => $claim->hospital_name ?? ($hospCode ?: 'Tidak Tersedia'),
                'service_date' => $claim->service_date,
                'sep_date' => $claim->sep_date,
                'jenis_pelayanan' => $claim->jenis_pelayanan,
                'poli_name' => $claim->poli_name,
                'dpjp_name' => $claim->dpjp_name,
                'primary_icd10' => $claim->primary_icd10,
                'primary_icd10_desc' => $claim->primary_icd10_desc,
                'secondary_icd10_list' => $claim->secondary_icd10_list,
                'claim_value' => $claim->claim_value,
                'claim_status' => $claim->claim_status,
                'status_color' => 'yellow',
                'detection_category' => 'data_tidak_lengkap',
                'detection_reason' => 'Data kunjungan tidak lengkap ('.implode(', ', $missing).'). Sistem tidak membuat kesimpulan otomatis.',
                'missing_fields' => $missing,
                'is_duplicate_sep' => false,
            ]);

            $aiAnalysis = $this->aiService->analyzeEpisode($episode, collect([$visit]), $episode->bpjs_context ?? []);
            $episode->update(['ai_analysis' => $aiAnalysis]);
        });

        return ['episodes_yellow' => 1];
    }

    public function resolvePatientIdentityKey(CasemixClaim $claim): ?string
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

        // Jangan pernah gunakan nama pasien sebagai satu-satunya identitas
        return null;
    }

    /**
     * @return array<int, string>
     */
    public function detectMissingFields(CasemixClaim $claim): array
    {
        $missing = [];
        if ($this->resolvePatientIdentityKey($claim) === null) {
            $missing[] = 'Identitas Pasien (No. BPJS / NIK / No. RM)';
        }
        if (blank($claim->hospital_code)) {
            $missing[] = 'Kode / Nama Rumah Sakit';
        }
        if ($claim->service_date === null) {
            $missing[] = 'Tanggal Pelayanan Tervalidasi';
        }
        if ($claim->jenis_pelayanan !== 'RJ') {
            $missing[] = 'Jenis Pelayanan Rawat Jalan';
        }
        if (blank($claim->primary_icd10)) {
            $missing[] = 'Diagnosis Utama ICD-10';
        }

        return $missing;
    }

    protected function queryClaimsForPatientHospital(string $identityKey, string $hospitalCode): Collection
    {
        [$type, $hash] = explode(':', $identityKey, 2);

        $query = CasemixClaim::query()
            ->where(function ($q) {
                $q->where('jenis_pelayanan', 'RJ')
                    ->orWhereNull('jenis_pelayanan')
                    ->orWhere('jenis_pelayanan', '');
            })
            ->where('hospital_code', $hospitalCode);

        switch ($type) {
            case 'BPJS':
                $query->where('no_peserta_hash', $hash);
                break;
            case 'NIK':
                $query->where('patient_nik_hash', $hash)->whereNull('no_peserta_hash');
                break;
            case 'RM':
                $query->where('patient_mrn_hash', $hash)->whereNull('no_peserta_hash')->whereNull('patient_nik_hash');
                break;
            default:
                $query->whereRaw('1 = 0');
                break;
        }

        return $query->orderBy('service_date')->orderBy('id')->get();
    }

    protected function buildBpjsContext(Collection $claims, bool $hasRmMismatch, bool $differentDiagnosis = false): array
    {
        $exceptions = [];

        $polis = $claims->pluck('poli_name')->filter()->map(fn ($p) => trim((string) $p))->unique()->values();
        if ($polis->count() > 1) {
            $exceptions[] = 'Terdapat perbedaan poli/unit layanan antar kunjungan ('.$polis->implode(', ').') — periksa kemungkinan rujuk internal atau konsultasi spesialisasi berbeda.';
        }

        $allCodes = $claims->pluck('primary_icd10')->merge($claims->flatMap(fn ($c) => $c->icd9cm_list ?? []))->filter()->map(fn ($c) => strtoupper((string) $c))->all();
        if (in_array('N18.5', $allCodes, true) || in_array('39.95', $allCodes, true) || str_contains(strtolower($polis->implode(' ')), 'hemodialisis')) {
            $exceptions[] = 'Terindikasi layanan Hemodialisis/penyakit ginjal kronis — periksa ketentuan pengecualian terapi serial rutin BPJS.';
        }
        if (collect($allCodes)->contains(fn ($c) => str_starts_with($c, 'Z51') || str_starts_with($c, '99.25') || str_starts_with($c, '93.'))) {
            $exceptions[] = 'Terindikasi kode terapi serial/rehabilitasi/kemoterapi (Z51/99.25/93.x) — verifikasi apakah termasuk paket layanan terjadwal yang dikecualikan.';
        }
        if ($differentDiagnosis) {
            $exceptions[] = 'Diagnosis utama berbeda antar kunjungan — tidak otomatis dikategorikan fragmentasi; cek kemungkinan kondisi klinis baru atau ketidakkonsistenan koding.';
        }
        if ($hasRmMismatch) {
            $exceptions[] = 'Peringatan pembanding identitas: No. RM berbeda ditemukan pada Nomor BPJS yang sama.';
        }

        return [
            'exceptions' => $exceptions,
            'polis' => $polis->all(),
            'rm_mismatch' => $hasRmMismatch,
            'different_diagnosis' => $differentDiagnosis,
            'regulations' => [
                'Verifikasi episode pelayanan rawat jalan sesuai PMK No. 26 Tahun 2021 tentang Pedoman INA-CBG.',
                'Verifikasi indikasi medis kunjungan ulang, rujuk internal antar poli, dan bukti resume medis sebelum pengajuan klaim.',
            ],
        ];
    }

    protected function buildEpisodeCode(string $identityKey, string $hospitalCode, string $dx, string $dateStr, string $tag): string
    {
        return 'FRAG-'.strtoupper(substr(hash('sha256', "{$identityKey}|{$hospitalCode}|{$dx}|{$dateStr}|{$tag}"), 0, 14));
    }
}
