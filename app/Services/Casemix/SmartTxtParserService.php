<?php

namespace App\Services\Casemix;

use App\Models\ParserProfile;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SmartTxtParserService
{
    /**
     * Inspect raw TXT file content to detect encoding, delimiter, structure,
     * format/version, matching parser profile, and preview rows.
     */
    public function inspect(string $rawContent, ?ParserProfile $preferredProfile = null): array
    {
        $encoding = $this->detectEncoding($rawContent);
        $utf8Content = $this->convertToUtf8($rawContent, $encoding);

        if (str_contains($utf8Content, '----BEGIN ENCRYPTED DATA----')) {
            return [
                'valid' => false,
                'error' => 'File TXT E-Klaim masih terenkripsi (----BEGIN ENCRYPTED DATA----). Silakan ekspor ulang file TXT tanpa enkripsi (unencrypted / plain text) dari aplikasi E-Klaim.',
                'encoding' => $encoding,
                'delimiter' => null,
                'delimiter_label' => 'Terenkripsi E-Klaim',
                'record_structure' => 'encrypted_eklaim',
                'detected_format' => 'E-Klaim Terenkripsi',
                'detected_version' => null,
                'matched_profile' => null,
                'mapping_required' => false,
                'headers' => [],
                'preview_rows' => [],
                'total_data_rows' => 0,
            ];
        }

        $lines = preg_split("/\r\n|\n|\r/", $utf8Content) ?: [];
        $metaVersion = null;
        $metaFormat = null;
        $metaHospitalCode = null;
        $metaHospitalName = null;
        $cleanLines = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }
            if (str_starts_with($trimmed, '#') || str_starts_with($trimmed, '//')) {
                if (preg_match('/(E-?KLAIM|INA-?CBG)[^\r\n]*/i', $trimmed, $m)) {
                    $metaFormat = trim($m[0]);
                }
                if (preg_match('/v(?:er(?:si|sion)?)?[\s:=]*([0-9]+(?:\.[0-9]+)*)/i', $trimmed, $m)) {
                    $metaVersion = $m[1];
                }
                if (preg_match('/(?:KODE_?RS|FASKES)[\s:=]+([A-Za-z0-9\-_]+)/i', $trimmed, $m)) {
                    $metaHospitalCode = strtoupper(trim($m[1]));
                }
                if (preg_match('/\s-\s((?:RS|RSUD|RSU|RSUP|RSI|RSIA|Klinik)[^\r\n#]+)/i', $trimmed, $m)) {
                    $metaHospitalName = trim($m[1]);
                }
                continue;
            }
            $cleanLines[] = $line;
        }

        if (count($cleanLines) === 0) {
            return [
                'valid' => false,
                'error' => 'File TXT tidak memiliki baris data yang dapat dibaca.',
                'encoding' => $encoding,
                'delimiter' => null,
                'delimiter_label' => 'Tidak terdeteksi',
                'record_structure' => 'empty',
                'detected_format' => $metaFormat,
                'detected_version' => $metaVersion,
                'matched_profile' => null,
                'mapping_required' => true,
                'headers' => [],
                'preview_rows' => [],
                'total_data_rows' => 0,
            ];
        }

        $sampleLines = array_slice($cleanLines, 0, 20);
        $delimiterInfo = $this->detectDelimiter($sampleLines);
        $delimiter = $delimiterInfo['delimiter'];

        if ($delimiter === null) {
            return [
                'valid' => true,
                'error' => null,
                'encoding' => $encoding,
                'delimiter' => null,
                'delimiter_label' => 'Tidak terdeteksi',
                'record_structure' => 'unrecognized_or_unstructured',
                'detected_format' => $metaFormat ?? 'Format Tidak Dikenali',
                'detected_version' => $metaVersion,
                'matched_profile' => null,
                'mapping_required' => true,
                'headers' => [],
                'preview_rows' => array_slice(array_map(fn ($l) => [$l], $sampleLines), 0, 10),
                'total_data_rows' => count($cleanLines),
            ];
        }

        $parsedSample = array_map(
            fn (string $line) => $this->splitLine($line, $delimiter),
            $sampleLines
        );

        $firstRow = $parsedSample[0] ?? [];
        $hasHeader = $this->looksLikeHeader($firstRow);
        $headers = $hasHeader
            ? array_map(fn ($h) => trim((string) $h), $firstRow)
            : array_map(fn ($idx) => 'KOLOM_'.($idx + 1), array_keys($firstRow));

        $previewDataRows = $hasHeader ? array_slice($parsedSample, 1, 10) : array_slice($parsedSample, 0, 10);
        $totalDataRows = $hasHeader ? max(0, count($cleanLines) - 1) : count($cleanLines);

        $profiles = ParserProfile::where('is_active', true)->get();
        $matchedProfile = $preferredProfile ?? $this->matchProfile($headers, $delimiter, $profiles);

        $resolvedMapping = $this->resolveColumnMapping($headers, $matchedProfile);
        $mappingConfidence = $this->evaluateMappingConfidence($resolvedMapping);

        $recordStructure = $hasHeader ? 'delimited_with_header' : 'delimited_headerless';
        $mappingRequired = ! $hasHeader || ! $mappingConfidence['sufficient'];

        return [
            'valid' => true,
            'error' => null,
            'encoding' => $encoding,
            'delimiter' => $delimiter,
            'delimiter_label' => $delimiterInfo['label'],
            'record_structure' => $recordStructure,
            'has_header' => $hasHeader,
            'detected_format' => $metaFormat ?? (optional($matchedProfile)->name ?? 'Delimited TXT (Perlu Pemetaan)'),
            'detected_version' => $metaVersion ?? optional($matchedProfile)->version,
            'meta_hospital_code' => $metaHospitalCode,
            'meta_hospital_name' => $metaHospitalName,
            'matched_profile' => $matchedProfile,
            'resolved_mapping' => $resolvedMapping,
            'mapping_confidence' => $mappingConfidence,
            'mapping_required' => $mappingRequired,
            'headers' => $headers,
            'preview_rows' => $previewDataRows,
            'total_data_rows' => $totalDataRows,
        ];
    }

    /**
     * Parse full TXT content using either a matched ParserProfile or explicit user column mapping.
     *
     * @return array{records: array<int, array<string, mixed>>, errors: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function parse(
        string $rawContent,
        ?ParserProfile $profile = null,
        ?array $manualMapping = null,
        ?string $overrideDelimiter = null,
        ?bool $overrideHasHeader = null
    ): array {
        $inspection = $this->inspect($rawContent, $profile);
        if (! ($inspection['valid'] ?? false)) {
            return [
                'records' => [],
                'errors' => [['row' => 0, 'message' => $inspection['error'] ?? 'File tidak valid.']],
                'meta' => $inspection,
            ];
        }

        $encoding = $inspection['encoding'];
        $utf8Content = $this->convertToUtf8($rawContent, $encoding);
        $delimiter = $overrideDelimiter ?? $inspection['delimiter'] ?? "\t";
        $hasHeader = $overrideHasHeader ?? ($inspection['has_header'] ?? true);

        $rawLines = preg_split("/\r\n|\n|\r/", $utf8Content) ?: [];
        $dataLines = [];
        foreach ($rawLines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#') || str_starts_with($trimmed, '//')) {
                continue;
            }
            $dataLines[] = $line;
        }

        if (count($dataLines) === 0) {
            return [
                'records' => [],
                'errors' => [['row' => 0, 'message' => 'Tidak ada baris data pada file TXT.']],
                'meta' => $inspection,
            ];
        }

        $headers = $inspection['headers'];
        $startIndex = 0;
        if ($hasHeader) {
            $headers = array_map(fn ($h) => trim((string) $h), $this->splitLine($dataLines[0], $delimiter));
            $startIndex = 1;
        } elseif (empty($headers)) {
            $firstCols = $this->splitLine($dataLines[0], $delimiter);
            $headers = array_map(fn ($i) => 'KOLOM_'.($i + 1), array_keys($firstCols));
        }

        $fieldToIndex = $this->buildFieldIndexMap($headers, $profile, $manualMapping);

        if (! isset($fieldToIndex['no_sep'])) {
            return [
                'records' => [],
                'errors' => [['row' => 1, 'message' => 'Kolom Nomor SEP tidak ditemukan. Lakukan mapping kolom terlebih dahulu.']],
                'meta' => array_merge($inspection, ['mapping_required' => true]),
            ];
        }

        $diagSep = optional($profile)->diagnosis_separator ?: ';';
        $procSep = optional($profile)->procedure_separator ?: ';';
        $decimalSep = optional($profile)->decimal_separator ?: '.';
        $dateFormat = optional($profile)->date_format ?: 'Y-m-d';

        $records = [];
        $errors = [];

        for ($i = $startIndex; $i < count($dataLines); $i++) {
            $rowNumber = $i + 1;
            $cols = $this->splitLine($dataLines[$i], $delimiter);

            if (count(array_filter($cols, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $assocRaw = [];
            foreach ($headers as $idx => $headerName) {
                $assocRaw[$headerName] = isset($cols[$idx]) ? trim((string) $cols[$idx]) : null;
            }

            $getField = function (string $field) use ($fieldToIndex, $cols): ?string {
                if (! isset($fieldToIndex[$field])) {
                    return null;
                }
                $idx = $fieldToIndex[$field];
                if (! array_key_exists($idx, $cols)) {
                    return null;
                }
                $val = trim((string) $cols[$idx]);

                return $val === '' || $val === '-' || strtoupper($val) === 'NULL' ? null : $val;
            };

            $noSep = $getField('no_sep');
            if (blank($noSep)) {
                $errors[] = [
                    'row' => $rowNumber,
                    'message' => 'Nomor SEP kosong atau tidak terbaca.',
                    'raw_preview' => mb_substr($dataLines[$i], 0, 120),
                ];
                continue;
            }

            $admissionDate = $this->parseDate($getField('admission_date'), $dateFormat);
            $dischargeDate = $this->parseDate($getField('discharge_date'), $dateFormat);
            $sepDate = $this->parseDate($getField('sep_date'), $dateFormat);
            $serviceDate = $this->parseDate($getField('service_date'), $dateFormat) ?? $sepDate ?? $admissionDate ?? $dischargeDate;
            $sepDate = $sepDate ?? $serviceDate;

            $hasHospitalCol = isset($fieldToIndex['hospital_code']) || isset($fieldToIndex['hospital_name']);
            $rawHospitalCode = $getField('hospital_code');
            $rawHospitalName = $getField('hospital_name');

            if ($rawHospitalCode !== null || $rawHospitalName !== null) {
                $hospitalName = $rawHospitalName ?? $rawHospitalCode;
                $hospitalCode = $rawHospitalCode
                    ? strtoupper(preg_replace('/\s+/', '_', trim($rawHospitalCode)) ?? trim($rawHospitalCode))
                    : strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', trim((string) $rawHospitalName)) ?? '');
                $hospitalCode = trim($hospitalCode, '_');
            } elseif (! $hasHospitalCol && (($inspection['meta_hospital_code'] ?? null) !== null || ($inspection['meta_hospital_name'] ?? null) !== null)) {
                $hospitalName = $inspection['meta_hospital_name'] ?? $inspection['meta_hospital_code'];
                $hospitalCode = $inspection['meta_hospital_code']
                    ?? trim(strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $hospitalName) ?? ''), '_');
            } else {
                $hospitalCode = null;
                $hospitalName = null;
            }

            $losDays = (int) ($this->parseNumber($getField('los_days'), $decimalSep) ?? 0);
            if ($losDays <= 0 && $admissionDate && $dischargeDate) {
                $losDays = max(1, (int) $admissionDate->diffInDays($dischargeDate) + 1);
            } elseif ($losDays <= 0) {
                $losDays = 1;
            }

            $jenisPelayanan = $this->normalizeServiceType($getField('jenis_pelayanan'));
            $kelasRawat = $this->normalizeKelasRawat($getField('kelas_rawat'), $jenisPelayanan);

            $primaryIcd10 = $this->normalizeCode($getField('primary_icd10'));
            $secondaryList = $this->parseCodeList($getField('secondary_icd10'), $diagSep);
            // Pada ekspor resmi E-Klaim Kemenkes (hanya kolom DIAGLIST tanpa DIAG_UTAMA terpisah),
            // kode pertama di DIAGLIST adalah Diagnosis Utama dan sisanya Diagnosis Sekunder.
            if ($primaryIcd10 === null && ! isset($fieldToIndex['primary_icd10']) && ! empty($secondaryList)) {
                $primaryIcd10 = array_shift($secondaryList);
            }
            $secondaryList = array_values(array_filter(
                $secondaryList,
                fn (string $c) => $c !== $primaryIcd10
            ));

            $icd9cmList = $this->parseCodeList($getField('icd9cm_list'), $procSep);

            $inacbgCode = $this->normalizeInacbgCode($getField('inacbg_code'));
            $severityLevel = $this->parseSeverity($getField('severity_level'), $inacbgCode);

            $tarifInacbg = $this->parseNumber($getField('tarif_inacbg'), $decimalSep) ?? 0.0;
            $tarifRs = $this->parseNumber($getField('tarif_rs'), $decimalSep) ?? 0.0;
            $claimValue = $this->parseNumber($getField('claim_value'), $decimalSep) ?? $tarifInacbg;
            $approvedRaw = $getField('approved_value');
            $claimStatus = $this->normalizeClaimStatus($getField('claim_status'));
            $approvedValue = $approvedRaw !== null
                ? ($this->parseNumber($approvedRaw, $decimalSep) ?? 0.0)
                : ($claimStatus === 'approved' ? $claimValue : 0.0);

            $records[] = [
                'row_number' => $rowNumber,
                'hospital_code' => $hospitalCode ?: null,
                'hospital_name' => $hospitalName ?: null,
                'no_sep' => $noSep,
                'no_peserta' => $getField('no_peserta'),
                'patient_name' => $getField('patient_name'),
                'patient_mrn' => $getField('patient_mrn'),
                'patient_nik' => $getField('patient_nik'),
                'admission_date' => optional($admissionDate)->format('Y-m-d'),
                'discharge_date' => optional($dischargeDate)->format('Y-m-d'),
                'service_date' => optional($serviceDate)->format('Y-m-d'),
                'sep_date' => optional($sepDate)->format('Y-m-d'),
                'los_days' => $losDays,
                'jenis_pelayanan' => $jenisPelayanan,
                'kelas_rawat' => $kelasRawat,
                'poli_name' => $getField('poli_name'),
                'dpjp_code' => $getField('dpjp_code'),
                'dpjp_name' => $getField('dpjp_name'),
                'discharge_status' => $getField('discharge_status'),
                'primary_icd10' => $primaryIcd10,
                'secondary_icd10_list' => $secondaryList,
                'icd9cm_list' => $icd9cmList,
                'inacbg_code' => $inacbgCode,
                'inacbg_desc' => $getField('inacbg_desc'),
                'severity_level' => $severityLevel,
                'tarif_inacbg' => $tarifInacbg,
                'tarif_rs' => $tarifRs,
                'claim_value' => $claimValue,
                'approved_value' => $approvedValue,
                'claim_status' => $claimStatus,
                'pending_actual_reason' => $getField('pending_actual_reason'),
                'grouper_status' => $getField('grouper_status') ?? ($inacbgCode ? 'grouped' : 'ungrouped'),
                'raw_record' => $assocRaw,
            ];
        }

        return [
            'records' => $records,
            'errors' => $errors,
            'meta' => $inspection,
        ];
    }

    public function detectEncoding(string $content): string
    {
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            return 'UTF-8-BOM';
        }
        if (str_starts_with($content, "\xFF\xFE")) {
            return 'UTF-16LE';
        }
        if (str_starts_with($content, "\xFE\xFF")) {
            return 'UTF-16BE';
        }
        if (mb_check_encoding($content, 'UTF-8')) {
            return 'UTF-8';
        }

        $detected = mb_detect_encoding($content, ['UTF-8', 'Windows-1252', 'ISO-8859-1', 'ASCII'], true);

        return $detected ?: 'Windows-1252';
    }

    public function convertToUtf8(string $content, string $encoding): string
    {
        if ($encoding === 'UTF-8-BOM') {
            return substr($content, 3);
        }
        if ($encoding === 'UTF-8') {
            return $content;
        }

        $source = $encoding === 'UTF-8-BOM' ? 'UTF-8' : $encoding;
        $converted = @mb_convert_encoding($content, 'UTF-8', $source);

        return $converted !== false ? $converted : $content;
    }

    /**
     * @param  array<int, string>  $sampleLines
     * @return array{delimiter: ?string, label: string}
     */
    protected function detectDelimiter(array $sampleLines): array
    {
        $candidates = [
            "\t" => 'Tab (\t)',
            '|' => 'Pipe (|)',
            ';' => 'Semicolon (;)',
            ',' => 'Comma (,)',
        ];

        $bestDelimiter = null;
        $bestScore = 0;
        $bestLabel = 'Tidak terdeteksi';

        foreach ($candidates as $delim => $label) {
            $counts = [];
            foreach ($sampleLines as $line) {
                $parts = $this->splitLine($line, $delim);
                $counts[] = count($parts);
            }
            $avgCols = array_sum($counts) / max(1, count($counts));
            if ($avgCols < 3) {
                continue;
            }
            $firstCount = $counts[0];
            $consistentRows = count(array_filter($counts, fn ($c) => $c === $firstCount));
            $consistencyRatio = $consistentRows / max(1, count($counts));
            $score = ($avgCols * 2) + ($consistencyRatio * 20);

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestDelimiter = $delim;
                $bestLabel = $label;
            }
        }

        return [
            'delimiter' => $bestDelimiter,
            'label' => $bestLabel,
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function splitLine(string $line, string $delimiter): array
    {
        if ($delimiter === "\t" || $delimiter === '|') {
            return str_getcsv($line, $delimiter, '"', '\\');
        }

        return str_getcsv($line, $delimiter, '"', '\\');
    }

    protected function looksLikeHeader(array $firstRow): bool
    {
        $joined = strtoupper(implode(' ', $firstRow));
        $headerKeywords = ['SEP', 'DIAG', 'INACBG', 'CBG', 'TARIF', 'KARTU', 'PESERTA', 'RAWAT', 'POLI', 'DPJP', 'PROSEDUR', 'TGL'];
        $hits = 0;
        foreach ($headerKeywords as $kw) {
            if (str_contains($joined, $kw)) {
                $hits++;
            }
        }

        return $hits >= 2;
    }

    /**
     * @param  Collection<int, ParserProfile>  $profiles
     */
    protected function matchProfile(array $headers, string $delimiter, Collection $profiles): ?ParserProfile
    {
        $normalizedHeaders = array_map(fn ($h) => $this->normalizeHeaderKey($h), $headers);
        $bestProfile = null;
        $bestScore = 0;

        foreach ($profiles as $profile) {
            $score = 0;
            if ($profile->delimiter === $delimiter) {
                $score += 5;
            }

            foreach (($profile->signature_headers ?? []) as $sig) {
                if (in_array($this->normalizeHeaderKey((string) $sig), $normalizedHeaders, true)) {
                    $score += 10;
                }
            }

            foreach (($profile->column_mapping ?? []) as $aliases) {
                foreach ((array) $aliases as $alias) {
                    if (in_array($this->normalizeHeaderKey((string) $alias), $normalizedHeaders, true)) {
                        $score += 2;
                        break;
                    }
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestProfile = $profile;
            }
        }

        return $bestScore >= 12 ? $bestProfile : null;
    }

    protected function resolveColumnMapping(array $headers, ?ParserProfile $profile): array
    {
        $defaultAliases = optional($profile)->column_mapping ?? [
            'no_sep' => ['NO_SEP', 'SEP', 'NOMOR_SEP', 'NOSEP', 'NO.SEP'],
            'no_peserta' => ['NO_KARTU', 'NO_PESERTA', 'NOKARTU', 'NOMOR_KARTU', 'NO_BPJS', 'NOBPJS', 'KARTU_BPJS'],
            'patient_name' => ['NAMA_PASIEN', 'NAMA', 'PATIENT_NAME', 'NAMA_PESERTA'],
            'patient_mrn' => ['NO_RM', 'NORM', 'MRN', 'REKAM_MEDIS', 'NOMOR_RM', 'RM'],
            'patient_nik' => ['NIK', 'NO_NIK', 'NO_KTP', 'KTP', 'NIK_PASIEN'],
            'hospital_code' => ['KODE_RS', 'KD_RS', 'KODE_FASKES', 'KD_FASKES', 'FASKES', 'RS_CODE', 'PPK_PELAYANAN', 'KODE_PPK'],
            'hospital_name' => ['NAMA_RS', 'RUMAH_SAKIT', 'RS', 'NAMA_FASKES', 'FASKES_NAME'],
            'admission_date' => ['TGL_MASUK', 'TANGGAL_MASUK', 'TGL_MRS'],
            'discharge_date' => ['TGL_PULANG', 'TGL_KELUAR', 'TANGGAL_KELUAR', 'TGL_KRS'],
            'service_date' => ['TGL_PELAYANAN', 'TANGGAL_PELAYANAN', 'TGL_KUNJUNGAN', 'TANGGAL_KUNJUNGAN', 'SERVICE_DATE', 'TGL_MASUK', 'TGL_SEP'],
            'sep_date' => ['TGL_SEP', 'TANGGAL_SEP', 'SEP_DATE', 'TGL_PEMBUATAN_SEP'],
            'los_days' => ['LOS', 'LAMA_RAWAT'],
            'jenis_pelayanan' => ['JNS_PELAYANAN', 'JENIS_PELAYANAN', 'JENIS_RAWAT', 'PTD', 'TIPE_PELAYANAN'],
            'kelas_rawat' => ['KLS_RAWAT', 'KELAS_RAWAT', 'KELAS'],
            'poli_name' => ['POLI', 'NAMA_POLI', 'POLIKLINIK', 'UNIT_LAYANAN', 'NM_POLI'],
            'dpjp_code' => ['KODE_DPJP', 'DPJP_CODE'],
            'dpjp_name' => ['DPJP', 'NAMA_DPJP', 'DOKTER', 'NAMA_DOKTER'],
            'primary_icd10' => ['DIAG_UTAMA', 'ICD10_UTAMA', 'DIAGNOSIS_UTAMA', 'KD_PENYAKIT', 'ICD10', 'KODE_ICD10', 'DIAG_PRIMER'],
            'secondary_icd10' => ['DIAG_SEKUNDER', 'DIAGLIST', 'ICD10_SEKUNDER', 'DIAGNOSIS_SEKUNDER'],
            'icd9cm_list' => ['PROSEDUR', 'PROCLIST', 'ICD9CM', 'TINDAKAN'],
            'inacbg_code' => ['KODE_INACBG', 'INACBG', 'KODE_CBG'],
            'inacbg_desc' => ['DESKRIPSI_INACBG', 'DESK_INACBG'],
            'severity_level' => ['SEVERITY', 'SEVERITY_LEVEL'],
            'tarif_inacbg' => ['TARIF_INACBG', 'TOTAL_TARIF', 'TARIF_CBG'],
            'tarif_rs' => ['TARIF_RS', 'BILLING_RS'],
            'claim_value' => ['NILAI_KLAIM', 'TARIF_INACBG'],
            'approved_value' => ['NILAI_DISETUJUI', 'TARIF_DISETUJUI'],
            'claim_status' => ['STATUS_KLAIM', 'STATUS'],
            'pending_actual_reason' => ['KET_PENDING', 'ALASAN_PENDING'],
        ];

        // Also ensure fragmentation-related fields (NIK, sep_date, hospital_code, hospital_name) are resolved even when a ParserProfile has an older column_mapping
        $supplementalAliases = [
            'patient_nik' => ['NIK', 'NO_NIK', 'NO_KTP', 'KTP', 'NIK_PASIEN'],
            'hospital_code' => ['KODE_RS', 'KD_RS', 'KODE_FASKES', 'KD_FASKES', 'FASKES', 'RS_CODE', 'PPK_PELAYANAN', 'KODE_PPK'],
            'hospital_name' => ['NAMA_RS', 'RUMAH_SAKIT', 'RS', 'NAMA_FASKES', 'FASKES_NAME'],
            'sep_date' => ['TGL_SEP', 'TANGGAL_SEP', 'SEP_DATE', 'TGL_PEMBUATAN_SEP'],
        ];
        foreach ($supplementalAliases as $suppField => $suppList) {
            if (! isset($defaultAliases[$suppField])) {
                $defaultAliases[$suppField] = $suppList;
            }
        }

        $normalizedHeaders = [];
        foreach ($headers as $idx => $h) {
            $normalizedHeaders[$idx] = $this->normalizeHeaderKey($h);
        }

        $resolved = [];
        foreach ($defaultAliases as $field => $aliases) {
            foreach ((array) $aliases as $alias) {
                $normAlias = $this->normalizeHeaderKey((string) $alias);
                $foundIdx = array_search($normAlias, $normalizedHeaders, true);
                if ($foundIdx !== false) {
                    $resolved[$field] = $headers[$foundIdx];
                    break;
                }
            }
        }

        return $resolved;
    }

    protected function evaluateMappingConfidence(array $resolved): array
    {
        $hasSep = isset($resolved['no_sep']);
        $hasClinical = isset($resolved['primary_icd10']) || isset($resolved['secondary_icd10']) || isset($resolved['inacbg_code']);
        $hasFinancial = isset($resolved['tarif_inacbg']) || isset($resolved['claim_value']) || isset($resolved['tarif_rs']);

        $score = count($resolved);

        return [
            'mapped_fields_count' => $score,
            'has_sep' => $hasSep,
            'has_clinical' => $hasClinical,
            'has_financial' => $hasFinancial,
            'sufficient' => $hasSep && ($hasClinical || isset($resolved['no_peserta']) || isset($resolved['service_date'])),
        ];
    }

    protected function buildFieldIndexMap(array $headers, ?ParserProfile $profile, ?array $manualMapping): array
    {
        $resolved = $this->resolveColumnMapping($headers, $profile);
        if (! empty($manualMapping)) {
            foreach ($manualMapping as $field => $columnNameOrIndex) {
                if (! str_starts_with((string) $field, '_') && filled($columnNameOrIndex)) {
                    $resolved[$field] = $columnNameOrIndex;
                }
            }
        }

        $indexMap = [];
        foreach ($resolved as $field => $columnRef) {
            if (is_numeric($columnRef) && isset($headers[(int) $columnRef])) {
                $indexMap[$field] = (int) $columnRef;
                continue;
            }
            $exact = array_search($columnRef, $headers, true);
            if ($exact !== false) {
                $indexMap[$field] = $exact;
                continue;
            }
            $normTarget = $this->normalizeHeaderKey((string) $columnRef);
            foreach ($headers as $idx => $h) {
                if ($this->normalizeHeaderKey($h) === $normTarget) {
                    $indexMap[$field] = $idx;
                    break;
                }
            }
        }

        return $indexMap;
    }

    protected function normalizeHeaderKey(string $header): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($header)) ?? '');
    }

    protected function parseDate(?string $value, string $preferredFormat = 'Y-m-d'): ?Carbon
    {
        if (blank($value)) {
            return null;
        }
        $clean = trim($value);
        $formats = array_unique([$preferredFormat, 'Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d', 'Ymd', 'd-m-Y H:i:s', 'Y-m-d H:i:s']);
        foreach ($formats as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $clean);
                if ($dt !== false) {
                    return $dt->startOfDay();
                }
            } catch (\Throwable $e) {
            }
        }
        try {
            return Carbon::parse($clean)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function parseNumber(?string $value, string $decimalSeparator = '.'): ?float
    {
        if (blank($value)) {
            return null;
        }
        $clean = preg_replace('/[^\d,.\-]/', '', trim($value)) ?? '';
        if ($clean === '' || $clean === '-') {
            return null;
        }

        if ($decimalSeparator === ',') {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } else {
            // Handle Indonesian thousands dot if no decimal or comma used as thousand separator
            if (substr_count($clean, ',') > 0 && substr_count($clean, '.') === 0) {
                $clean = str_replace(',', '', $clean);
            } elseif (substr_count($clean, '.') > 1) {
                $clean = str_replace('.', '', $clean);
            } else {
                $clean = str_replace(',', '', $clean);
            }
        }

        return is_numeric($clean) ? (float) $clean : null;
    }

    protected function normalizeServiceType(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }
        $v = strtoupper(trim($value));
        if (in_array($v, ['1', 'RI', 'RANAP', 'RAWAT INAP', 'INAP', 'IP'], true)) {
            return 'RI';
        }
        if (in_array($v, ['2', 'RJ', 'RAJAL', 'RAWAT JALAN', 'JALAN', 'OP'], true)) {
            return 'RJ';
        }

        return str_contains($v, 'INAP') ? 'RI' : (str_contains($v, 'JALAN') ? 'RJ' : $v);
    }

    protected function normalizeKelasRawat(?string $value, ?string $serviceType): string
    {
        if ($serviceType === 'RJ' && blank($value)) {
            return '0';
        }
        $v = strtoupper(trim((string) $value));
        $v = str_replace(['KELAS ', 'KLS ', 'RAWAT '], '', $v);
        if (in_array($v, ['1', '2', '3', 'VIP', '0'], true)) {
            return $v;
        }

        return $v !== '' ? $v : ($serviceType === 'RJ' ? '0' : '3');
    }

    protected function normalizeCode(?string $code): ?string
    {
        if (blank($code)) {
            return null;
        }

        return strtoupper(trim($code));
    }

    /**
     * @return array<int, string>
     */
    protected function parseCodeList(?string $value, string $preferredSep = ';'): array
    {
        if (blank($value)) {
            return [];
        }
        $parts = preg_split('/[;#|,]+/', $value) ?: [];
        $codes = [];
        foreach ($parts as $p) {
            $c = strtoupper(trim($p));
            if ($c !== '' && $c !== '-' && ! in_array($c, $codes, true)) {
                $codes[] = $c;
            }
        }

        return $codes;
    }

    protected function normalizeInacbgCode(?string $code): ?string
    {
        if (blank($code)) {
            return null;
        }

        return strtoupper(trim($code));
    }

    protected function parseSeverity(?string $value, ?string $inacbgCode): int
    {
        if (filled($value)) {
            $v = strtoupper(trim($value));
            if (in_array($v, ['3', 'III', 'BERAT'], true)) {
                return 3;
            }
            if (in_array($v, ['2', 'II', 'SEDANG'], true)) {
                return 2;
            }
            if (in_array($v, ['1', 'I', 'RINGAN'], true)) {
                return 1;
            }
            if (is_numeric($v)) {
                return max(0, min(3, (int) $v));
            }
        }

        if ($inacbgCode && preg_match('/-(III|II|I|0)$/', $inacbgCode, $m)) {
            switch ($m[1]) {
                case 'III':
                    return 3;
                case 'II':
                    return 2;
                case 'I':
                    return 1;
                default:
                    return 0;
            }
        }

        return 0;
    }

    protected function normalizeClaimStatus(?string $status): string
    {
        if (blank($status)) {
            return 'submitted';
        }
        $v = strtoupper(trim($status));

        if (str_contains($v, 'SETUJU') || str_contains($v, 'LAYAK') || $v === 'APPROVED' || $v === 'PAID') {
            return 'approved';
        }
        if (str_contains($v, 'PENDING') || str_contains($v, 'TUNDA')) {
            return 'pending_actual';
        }
        if (str_contains($v, 'TOLAK') || str_contains($v, 'TIDAK LAYAK') || $v === 'REJECTED') {
            return 'rejected';
        }
        if (str_contains($v, 'DISPUTE') || str_contains($v, 'SANGGAH')) {
            return 'disputed';
        }

        return 'submitted';
    }
}
