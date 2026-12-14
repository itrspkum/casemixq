<?php

namespace App\Services\Casemix;

use App\Models\CasemixClaim;
use Illuminate\Support\Collection;

class ClinicalConditionService
{
    public function getFilteredClaims(array $filters = []): Collection
    {
        $query = CasemixClaim::with(['riskAssessment', 'financialAnalysis', 'grouping']);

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

        return $query->orderByDesc('service_date')->orderByDesc('id')->get();
    }

    /**
     * 1. Amputasi pada Ulkus DM
     */
    public function analyzeDmUlcerAmputation(Collection $claims): array
    {
        $cases = collect();
        $breakdown = [
            'Amputasi Mayor (Atas/Bawah Lutut)' => 0,
            'Amputasi Minor (Jari/Kaki)' => 0,
            'Debridemen / Perawatan Luka' => 0,
            'Ulkus DM Tanpa Kode Tindakan' => 0,
        ];

        foreach ($claims as $claim) {
            $allDx = $this->allIcd10($claim);
            $allProc = $this->allIcd9($claim);

            $hasDm = $this->hasCodePrefix($allDx, ['E10', 'E11', 'E12', 'E13', 'E14']);
            $hasDmUlcerDx = $this->hasCodePrefix($allDx, ['E10.5', 'E11.5', 'E12.5', 'E13.5', 'E14.5', 'E10.6', 'E11.6', 'E14.6'])
                || ($hasDm && $this->hasCodePrefix($allDx, ['L97', 'L98.4', 'R02', 'M86']));
            $hasAmputation = $this->hasCodePrefix($allProc, ['84.1']);
            $hasDebridement = $this->hasCodePrefix($allProc, ['86.22', '86.28']);

            if (! $hasDmUlcerDx && ! ($hasDm && $hasAmputation)) {
                continue;
            }

            $isMajorAmp = $this->hasCodePrefix($allProc, ['84.15', '84.16', '84.17', '84.18', '84.19']);
            $isMinorAmp = $this->hasCodePrefix($allProc, ['84.10', '84.11', '84.12', '84.13', '84.14']);

            if ($isMajorAmp) {
                $category = 'Amputasi Mayor (Atas/Bawah Lutut)';
            } elseif ($isMinorAmp || $hasAmputation) {
                $category = 'Amputasi Minor (Jari/Kaki)';
            } elseif ($hasDebridement) {
                $category = 'Debridemen / Perawatan Luka';
            } else {
                $category = 'Ulkus DM Tanpa Kode Tindakan';
            }
            $breakdown[$category]++;

            $auditNotes = [];
            $status = 'SESUAI';
            if ($hasAmputation && ! $this->hasCodePrefix($allDx, ['E10.5', 'E11.5', 'E12.5', 'E13.5', 'E14.5'])) {
                $auditNotes[] = 'Tindakan amputasi tercatat namun kode DM sirkulasi perifer (.5) belum spesifik (mis. E11.5).';
                $status = 'PERLU_REVIEW';
            }
            if (! $hasAmputation && ! $hasDebridement && $claim->jenis_pelayanan === 'RI') {
                $auditNotes[] = 'Pasien RI Ulkus/Gangren DM tanpa kode ICD-9-CM tindakan (debridemen 86.22 / amputasi 84.1x) — cek laporan operasi.';
                $status = 'PERLU_REVIEW';
            }
            if ($hasAmputation) {
                $auditNotes[] = 'Wajib lampirkan Laporan Operasi amputasi, foto/status luka Wagner, dan informed consent.';
            }
            if (empty($auditNotes)) {
                $auditNotes[] = 'Kode diagnosis DM ulkus dan tindakan selaras; verifikasi berkas bedah standar.';
            }

            $cases->push([
                'claim' => $claim,
                'category' => $category,
                'icd10' => $allDx,
                'icd9' => $allProc,
                'audit_status' => $status,
                'audit_notes' => implode(' ', $auditNotes),
                'diff' => (float) $claim->tarif_inacbg - (float) $claim->tarif_rs,
            ]);
        }

        return [
            'cases' => $cases,
            'breakdown' => $breakdown,
            'summary' => [
                'total' => $cases->count(),
                'amputation_count' => $breakdown['Amputasi Mayor (Atas/Bawah Lutut)'] + $breakdown['Amputasi Minor (Jari/Kaki)'],
                'debridement_count' => $breakdown['Debridemen / Perawatan Luka'],
                'no_proc_count' => $breakdown['Ulkus DM Tanpa Kode Tindakan'],
                'review_count' => $cases->where('audit_status', 'PERLU_REVIEW')->count(),
                'total_inacbg' => (float) $cases->sum(fn ($c) => (float) $c['claim']->tarif_inacbg),
                'total_rs' => (float) $cases->sum(fn ($c) => (float) $c['claim']->tarif_rs),
                'avg_los' => round((float) $cases->avg(fn ($c) => $c['claim']->los_days), 1),
            ],
        ];
    }

    /**
     * 2. Neuropati DM - Kesesuaian PNPK
     */
    public function analyzeDmNeuropathyPnpk(Collection $claims): array
    {
        $cases = collect();
        $complianceBreakdown = [
            'Sesuai PNPK & Dagger-Asterisk' => 0,
            'Perlu Lengkapi Kode Pasangan' => 0,
            'Perlu Justifikasi Rawat Inap' => 0,
        ];

        foreach ($claims as $claim) {
            $allDx = $this->allIcd10($claim);

            $hasDmNeuroDagger = $this->hasCodePrefix($allDx, ['E10.4', 'E11.4', 'E12.4', 'E13.4', 'E14.4']);
            $hasNeuroAsterisk = $this->hasCodePrefix($allDx, ['G63.2', 'G59.0', 'G73.0', 'G99.0']);
            $hasDm = $this->hasCodePrefix($allDx, ['E10', 'E11', 'E12', 'E13', 'E14']);
            $hasGeneralNeuro = $this->hasCodePrefix($allDx, ['G62', 'G60', 'G56', 'G57', 'G58']);

            if (! $hasDmNeuroDagger && ! $hasNeuroAsterisk && ! ($hasDm && $hasGeneralNeuro)) {
                continue;
            }

            $issues = [];
            $pnpkChecklist = [
                'kode_dagger_asterisk' => $hasDmNeuroDagger && $hasNeuroAsterisk,
                'diagnosis_utama_tepat' => filled($claim->primary_icd10),
                'layanan_sesuai_pnpk' => true,
            ];

            if (! $hasDmNeuroDagger || ! $hasNeuroAsterisk) {
                $issues[] = ! $hasDmNeuroDagger
                    ? 'Kode manifestasi neuropati tanpa kode primer DM komplikasi neurologis (E10.4–E14.4).'
                    : 'Kode DM neurologis (E1x.4) belum dipasangkan dengan kode asterisk manifestasi (G63.2 / G59.0).';
            }

            $needsRiJustification = false;
            if ($claim->jenis_pelayanan === 'RI' && count($allDx) <= 2 && empty($this->allIcd9($claim))) {
                $needsRiJustification = true;
                $pnpkChecklist['layanan_sesuai_pnpk'] = false;
                $issues[] = 'Neuropati DM dirawat inap tanpa komorbiditas akut/tindakan tambahan — wajib lampirkan indikasi rawat inap sesuai PNPK DM (nyeri refrakter/krisis metabolik).';
            }

            if ($needsRiJustification) {
                $category = 'Perlu Justifikasi Rawat Inap';
                $status = 'PERLU_REVIEW';
            } elseif (! $pnpkChecklist['kode_dagger_asterisk']) {
                $category = 'Perlu Lengkapi Kode Pasangan';
                $status = 'PERLU_REVIEW';
            } else {
                $category = 'Sesuai PNPK & Dagger-Asterisk';
                $status = 'SESUAI_PNPK';
            }
            $complianceBreakdown[$category]++;

            $cases->push([
                'claim' => $claim,
                'category' => $category,
                'pnpk_status' => $status,
                'checklist' => $pnpkChecklist,
                'icd10' => $allDx,
                'notes' => ! empty($issues) ? implode(' ', $issues) : 'Memenuhi kaidah pairing Dagger-Asterisk PNPK DM (E1x.4 + G63.2/G59.0). Dokumentasikan pemeriksaan sensorik/monofilamen & HbA1c.',
            ]);
        }

        return [
            'cases' => $cases,
            'breakdown' => $complianceBreakdown,
            'summary' => [
                'total' => $cases->count(),
                'compliant_count' => $complianceBreakdown['Sesuai PNPK & Dagger-Asterisk'],
                'pairing_issue_count' => $complianceBreakdown['Perlu Lengkapi Kode Pasangan'],
                'ri_justification_count' => $complianceBreakdown['Perlu Justifikasi Rawat Inap'],
                'ri_count' => $cases->filter(fn ($c) => $c['claim']->jenis_pelayanan === 'RI')->count(),
                'rj_count' => $cases->filter(fn ($c) => $c['claim']->jenis_pelayanan === 'RJ')->count(),
            ],
        ];
    }

    /**
     * 3. Infeksi Nosokomial (Hospital-Acquired Infection / HAI)
     */
    public function analyzeNosocomialInfections(Collection $claims): array
    {
        $cases = collect();
        $breakdown = [
            'HAI Terkode Eksplisit (Y95 / T81.4 / T83.5 / T80.2)' => 0,
            'Suspek VAP / Terkait Ventilator' => 0,
            'Suspek Sepsis / ISK / Pneumonia Sekunder Rawat Lama' => 0,
        ];

        $explicitHaiPrefixes = ['Y95', 'T80.2', 'T81.4', 'T82.7', 'T83.5', 'T84.5', 'T84.6', 'T84.7', 'T85.7', 'J95.851'];

        foreach ($claims as $claim) {
            $allDx = $this->allIcd10($claim);
            $secDx = collect($claim->secondary_icd10_list ?? [])->map(fn ($c) => strtoupper(trim((string) $c)))->all();
            $allProc = $this->allIcd9($claim);

            $hasExplicitHai = $this->hasCodePrefix($allDx, $explicitHaiPrefixes);
            $hasVentilator = $this->hasCodePrefix($allProc, ['96.7']);
            $hasSecondaryPneumonia = $this->hasCodePrefix($secDx, ['J18', 'J15', 'J13', 'J14']);
            $hasSuspectVap = $hasVentilator && $hasSecondaryPneumonia;
            $hasSecondaryInfectionLongStay = $claim->jenis_pelayanan === 'RI'
                && (int) $claim->los_days >= 5
                && $this->hasCodePrefix($secDx, ['A41', 'A40', 'N39.0', 'J18', 'J15']);

            if (! $hasExplicitHai && ! $hasSuspectVap && ! $hasSecondaryInfectionLongStay) {
                continue;
            }

            if ($hasExplicitHai) {
                $category = 'HAI Terkode Eksplisit (Y95 / T81.4 / T83.5 / T80.2)';
                $riskLabel = 'TERKONFIRMASI HAI';
                $notes = 'Kode HAI eksplisit tercatat. Verifikasi laporan PPI, hasil kultur mikrobiologi, dan penentuan apakah mempengaruhi klaim/mutu.';
            } elseif ($hasSuspectVap) {
                $category = 'Suspek VAP / Terkait Ventilator';
                $riskLabel = 'KLARIFIKASI POA / PPI';
                $notes = 'Pasien dengan ventilator (96.7x) dan diagnosis sekunder pneumonia. Pastikan klarifikasi PPI apakah VAP atau pneumonia sudah ada saat masuk (POA).';
            } else {
                $category = 'Suspek Sepsis / ISK / Pneumonia Sekunder Rawat Lama';
                $riskLabel = 'KLARIFIKASI POA / PPI';
                $notes = "Rawat inap LOS {$claim->los_days} hari dengan infeksi sekunder (A41/N39.0/J18). Verifikasi status Present on Admission (POA) vs infeksi didapat di RS.";
            }
            $breakdown[$category]++;

            $cases->push([
                'claim' => $claim,
                'category' => $category,
                'risk_label' => $riskLabel,
                'is_explicit_hai' => $hasExplicitHai,
                'matched_codes' => array_values(array_filter($allDx, fn ($c) => $this->matchesAnyPrefix($c, array_merge($explicitHaiPrefixes, ['A41', 'A40', 'N39.0', 'J18', 'J15'])))),
                'icd9' => $allProc,
                'notes' => $notes,
            ]);
        }

        return [
            'cases' => $cases,
            'breakdown' => $breakdown,
            'summary' => [
                'total' => $cases->count(),
                'explicit_count' => $breakdown['HAI Terkode Eksplisit (Y95 / T81.4 / T83.5 / T80.2)'],
                'vap_suspect_count' => $breakdown['Suspek VAP / Terkait Ventilator'],
                'secondary_suspect_count' => $breakdown['Suspek Sepsis / ISK / Pneumonia Sekunder Rawat Lama'],
                'avg_los' => round((float) $cases->avg(fn ($c) => $c['claim']->los_days), 1),
                'total_rs' => (float) $cases->sum(fn ($c) => (float) $c['claim']->tarif_rs),
                'total_inacbg' => (float) $cases->sum(fn ($c) => (float) $c['claim']->tarif_inacbg),
            ],
        ];
    }

    /**
     * 4. Apendisitis: Apendektomi vs Laparotomi (K35-K37)
     */
    public function analyzeAppendicitis(Collection $claims): array
    {
        $cases = collect();
        $groupNames = [
            'Apendektomi (47.0x)' => [],
            'Laparotomi / Drainase (54.1x / 47.2)' => [],
            'Kombinasi Apendektomi + Laparotomi' => [],
            'Konservatif / Belum Terkode Tindakan' => [],
        ];

        foreach ($claims as $claim) {
            $allDx = $this->allIcd10($claim);
            $allProc = $this->allIcd9($claim);

            if (! $this->hasCodePrefix($allDx, ['K35', 'K36', 'K37'])) {
                continue;
            }

            $hasAppendectomy = $this->hasCodePrefix($allProc, ['47.0']);
            $hasLaparotomy = $this->hasCodePrefix($allProc, ['54.1', '47.2']);

            if ($hasAppendectomy && $hasLaparotomy) {
                $pathway = 'Kombinasi Apendektomi + Laparotomi';
            } elseif ($hasAppendectomy) {
                $pathway = 'Apendektomi (47.0x)';
            } elseif ($hasLaparotomy) {
                $pathway = 'Laparotomi / Drainase (54.1x / 47.2)';
            } else {
                $pathway = 'Konservatif / Belum Terkode Tindakan';
            }

            $auditFlags = [];
            $isComplicatedDx = $this->hasCodePrefix($allDx, ['K35.2', 'K35.3']);
            if ($this->hasCodePrefix($allDx, ['K37'])) {
                $auditFlags[] = 'Kode K37 (unspecified appendicitis) sebaiknya dispesifikkan ke K35.x/K36 sesuai laporan operasi & patologi anatomi.';
            }
            if ($pathway === 'Konservatif / Belum Terkode Tindakan' && $claim->jenis_pelayanan === 'RI') {
                $auditFlags[] = 'Kasus RI Apendisitis tanpa kode ICD-9-CM 47.0x/54.1x — verifikasi apakah terapi konservatif atau tindakan belum dikode.';
            }
            if ($isComplicatedDx && $pathway === 'Apendektomi (47.0x)') {
                $auditFlags[] = 'Apendisitis perforasi/peritonitis (K35.2/K35.3) — cek laporan operasi apakah dilakukan laparotomi/cuci rongga peritoneum (54.1x).';
            }

            $row = [
                'claim' => $claim,
                'pathway' => $pathway,
                'is_complicated' => $isComplicatedDx,
                'icd10' => $allDx,
                'icd9' => $allProc,
                'audit_status' => empty($auditFlags) ? 'SESUAI' : 'PERLU_REVIEW',
                'audit_notes' => ! empty($auditFlags) ? implode(' ', $auditFlags) : 'Kesesuaian diagnosis K35–K37 dan tindakan bedah baik.',
                'diff' => (float) $claim->tarif_inacbg - (float) $claim->tarif_rs,
            ];

            $groupNames[$pathway][] = $row;
            $cases->push($row);
        }

        $comparison = [];
        foreach ($groupNames as $label => $rows) {
            $col = collect($rows);
            $count = $col->count();
            $comparison[] = [
                'pathway' => $label,
                'count' => $count,
                'avg_los' => $count > 0 ? round((float) $col->avg(fn ($r) => $r['claim']->los_days), 1) : 0,
                'avg_inacbg' => $count > 0 ? round((float) $col->avg(fn ($r) => (float) $r['claim']->tarif_inacbg), 0) : 0,
                'avg_rs' => $count > 0 ? round((float) $col->avg(fn ($r) => (float) $r['claim']->tarif_rs), 0) : 0,
                'total_inacbg' => (float) $col->sum(fn ($r) => (float) $r['claim']->tarif_inacbg),
                'total_rs' => (float) $col->sum(fn ($r) => (float) $r['claim']->tarif_rs),
            ];
        }

        return [
            'cases' => $cases,
            'comparison' => $comparison,
            'summary' => [
                'total' => $cases->count(),
                'appendectomy_count' => count($groupNames['Apendektomi (47.0x)']),
                'laparotomy_count' => count($groupNames['Laparotomi / Drainase (54.1x / 47.2)']),
                'combined_count' => count($groupNames['Kombinasi Apendektomi + Laparotomi']),
                'conservative_count' => count($groupNames['Konservatif / Belum Terkode Tindakan']),
                'review_count' => $cases->where('audit_status', 'PERLU_REVIEW')->count(),
            ],
        ];
    }

    /**
     * 5. Validasi Frekuensi Prosedur
     */
    public function analyzeProcedureFrequency(Collection $claims): array
    {
        $singleSessionExpected = ['47.09', '47.01', '74.0', '74.1', '74.99', '84.15', '84.17', '54.11', '54.19', '36.1', '37.22'];
        $serialAcceptable = ['39.95', '99.04', '99.07', '99.25', '93.11', '93.39', '96.71', '96.72'];

        $procCounts = [];
        $intraSepDuplicates = collect();
        $patientProcGroups = [];
        $validationAlerts = collect();

        foreach ($claims as $claim) {
            $rawProcs = $this->rawProcedureSequence($claim);
            $uniqueProcs = array_values(array_unique($rawProcs));

            foreach ($uniqueProcs as $code) {
                $procCounts[$code] = ($procCounts[$code] ?? 0) + 1;
            }

            // Cek frekuensi ganda dalam 1 SEP
            $freqInClaim = array_count_values($rawProcs);
            foreach ($freqInClaim as $code => $qty) {
                if ($qty > 1) {
                    $isSingleExpected = $this->matchesAnyPrefix($code, $singleSessionExpected);
                    $intraSepDuplicates->push([
                        'claim' => $claim,
                        'code' => $code,
                        'qty' => $qty,
                        'severity' => $isSingleExpected ? 'TINGGI' : 'SEDANG',
                        'note' => $isSingleExpected
                            ? "Prosedur bedah tunggal {$code} tercatat {$qty}x dalam 1 SEP — wajib validasi kemungkinan duplikasi input ICD-9-CM."
                            : "Prosedur {$code} tercatat {$qty}x dalam 1 SEP — pastikan bukti frekuensi tindakan (mis. sesi serial/transfusi).",
                    ]);
                }
            }

            // Kumpulkan untuk cek pengulangan lintas SEP per pasien
            $patientKey = $claim->no_peserta_hash ?: ($claim->patient_nik_hash ?: $claim->patient_mrn_hash);
            if ($patientKey) {
                foreach ($uniqueProcs as $code) {
                    $patientProcGroups[$patientKey.'|'.$code][] = $claim;
                }
            }

            // Validasi aturan prosedur khusus
            $allDx = $this->allIcd10($claim);
            if ($this->hasCodePrefix($uniqueProcs, ['96.7']) && ! $this->hasCodePrefix($allDx, ['J96', 'R09.2', 'P22', 'J80'])) {
                $validationAlerts->push([
                    'claim' => $claim,
                    'rule' => 'Ventilator (96.7x) tanpa Diagnosis Gagal Napas',
                    'note' => 'Prosedur ventilator 96.7x tercatat namun diagnosis gagal napas (J96.x) belum ditemukan — pastikan laporan ICU & AGD.',
                ]);
            }
            if ($this->hasCodePrefix($uniqueProcs, ['39.95']) && ! $this->hasCodePrefix($allDx, ['N18', 'N17'])) {
                $validationAlerts->push([
                    'claim' => $claim,
                    'rule' => 'Hemodialisis (39.95) tanpa Diagnosis Ginjal',
                    'note' => 'Prosedur HD 39.95 tercatat namun kode gagal ginjal (N18.x/N17.x) tidak tercantum.',
                ]);
            }
        }

        // Hitung pengulangan lintas SEP per pasien
        $crossVisitRepeats = collect();
        foreach ($patientProcGroups as $key => $groupClaims) {
            if (count($groupClaims) < 2) {
                continue;
            }
            [, $code] = explode('|', $key, 2);
            $ordered = collect($groupClaims)->sortBy('service_date')->values();
            $isSerial = $this->matchesAnyPrefix($code, $serialAcceptable);

            $crossVisitRepeats->push([
                'code' => $code,
                'patient_masked' => $ordered->first()->patient_name_masked ?: ($ordered->first()->no_peserta_masked ?: 'Pasien'),
                'no_peserta_masked' => $ordered->first()->no_peserta_masked ?: '-',
                'count' => $ordered->count(),
                'dates' => $ordered->map(fn ($c) => optional($c->service_date)->format('d/m/Y') ?? '-')->implode(', '),
                'seps' => $ordered->pluck('no_sep')->implode(', '),
                'category' => $isSerial ? 'Terapi Serial Terjadwal' : 'Pengulangan Non-Serial (Perlu Validasi)',
                'claims' => $ordered,
            ]);
        }

        arsort($procCounts);
        $topProcedures = collect($procCounts)->take(12)->map(fn ($count, $code) => [
            'code' => $code,
            'count' => $count,
        ])->values();

        return [
            'top_procedures' => $topProcedures,
            'intra_sep_duplicates' => $intraSepDuplicates,
            'cross_visit_repeats' => $crossVisitRepeats->sortByDesc('count')->values(),
            'validation_alerts' => $validationAlerts,
            'summary' => [
                'claims_with_procedures' => $claims->filter(fn ($c) => ! empty($this->allIcd9($c)))->count(),
                'unique_procedure_codes' => count($procCounts),
                'intra_sep_dup_count' => $intraSepDuplicates->count(),
                'cross_visit_repeat_count' => $crossVisitRepeats->count(),
                'validation_alert_count' => $validationAlerts->count(),
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function allIcd10(CasemixClaim $claim): array
    {
        $codes = [];
        if (filled($claim->primary_icd10)) {
            $codes[] = strtoupper(trim((string) $claim->primary_icd10));
        }
        foreach (($claim->secondary_icd10_list ?? []) as $sec) {
            $c = strtoupper(trim((string) $sec));
            if ($c !== '' && ! in_array($c, $codes, true)) {
                $codes[] = $c;
            }
        }

        return $codes;
    }

    /**
     * @return array<int, string>
     */
    protected function allIcd9(CasemixClaim $claim): array
    {
        return array_values(array_unique($this->rawProcedureSequence($claim)));
    }

    /**
     * @return array<int, string>
     */
    protected function rawProcedureSequence(CasemixClaim $claim): array
    {
        $raw = json_decode((string) $claim->raw_record_encrypted, true) ?: [];
        $rawProcStr = $raw['PROCLIST'] ?? $raw['PROSEDUR'] ?? $raw['ICD9CM'] ?? null;

        if (filled($rawProcStr)) {
            $parts = preg_split('/[;#|,]+/', (string) $rawProcStr) ?: [];
            $out = [];
            foreach ($parts as $p) {
                $c = strtoupper(trim($p));
                if ($c !== '' && $c !== '-') {
                    $out[] = $c;
                }
            }
            if (! empty($out)) {
                return $out;
            }
        }

        return collect($claim->icd9cm_list ?? [])
            ->map(fn ($c) => strtoupper(trim((string) $c)))
            ->filter()
            ->values()
            ->all();
    }

    protected function hasCodePrefix(array $codes, array $prefixes): bool
    {
        foreach ($codes as $code) {
            if ($this->matchesAnyPrefix($code, $prefixes)) {
                return true;
            }
        }

        return false;
    }

    protected function matchesAnyPrefix(string $code, array $prefixes): bool
    {
        $norm = strtoupper(trim($code));
        foreach ($prefixes as $prefix) {
            $p = strtoupper(trim($prefix));
            if ($norm === $p || str_starts_with($norm, $p)) {
                return true;
            }
        }

        return false;
    }
}
