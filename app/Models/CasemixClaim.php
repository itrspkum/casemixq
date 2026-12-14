<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CasemixClaim extends Model
{
    protected $fillable = [
        'import_id',
        'user_id',
        'hospital_code',
        'hospital_name',
        'row_number',
        'no_sep',
        'no_peserta_masked',
        'no_peserta_hash',
        'no_peserta_encrypted',
        'patient_name_encrypted',
        'patient_name_masked',
        'patient_name_search',
        'patient_mrn_masked',
        'patient_mrn_hash',
        'patient_nik_masked',
        'patient_nik_encrypted',
        'patient_nik_hash',
        'admission_date',
        'discharge_date',
        'service_date',
        'sep_date',
        'los_days',
        'jenis_pelayanan',
        'kelas_rawat',
        'poli_name',
        'dpjp_code',
        'dpjp_name',
        'discharge_status',
        'primary_icd10',
        'primary_icd10_desc',
        'secondary_icd10_list',
        'icd9cm_list',
        'inacbg_code',
        'inacbg_desc',
        'severity_level',
        'tarif_inacbg',
        'tarif_rs',
        'claim_value',
        'approved_value',
        'claim_status',
        'pending_actual_reason',
        'grouper_status',
        'grouper_payload',
        'has_medical_record_attached',
        'verification_status',
        'raw_record_encrypted',
    ];

    protected $hidden = [
        'no_peserta_encrypted',
        'patient_name_encrypted',
        'patient_nik_encrypted',
        'raw_record_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'admission_date' => 'date',
            'discharge_date' => 'date',
            'service_date' => 'date',
            'sep_date' => 'date',
            'secondary_icd10_list' => 'array',
            'icd9cm_list' => 'array',
            'grouper_payload' => 'array',
            'has_medical_record_attached' => 'boolean',
            'tarif_inacbg' => 'decimal:2',
            'tarif_rs' => 'decimal:2',
            'claim_value' => 'decimal:2',
            'approved_value' => 'decimal:2',
            'no_peserta_encrypted' => 'encrypted',
            'patient_name_encrypted' => 'encrypted',
            'patient_nik_encrypted' => 'encrypted',
            'raw_record_encrypted' => 'encrypted',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(CasemixImport::class, 'import_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(ClaimDiagnosis::class, 'claim_id');
    }

    public function procedures(): HasMany
    {
        return $this->hasMany(ClaimProcedure::class, 'claim_id');
    }

    public function grouping(): HasOne
    {
        return $this->hasOne(ClaimGrouping::class, 'claim_id');
    }

    public function tariff(): HasOne
    {
        return $this->hasOne(ClaimTariff::class, 'claim_id');
    }

    public function riskAssessment(): HasOne
    {
        return $this->hasOne(ClaimRiskAssessment::class, 'claim_id');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(ClaimRecommendation::class, 'claim_id');
    }

    public function financialAnalysis(): HasOne
    {
        return $this->hasOne(ClaimFinancialAnalysis::class, 'claim_id');
    }

    public function fragmentationVisit(): HasOne
    {
        return $this->hasOne(FragmentationVisit::class, 'claim_id');
    }

    public function purification(): HasOne
    {
        return $this->hasOne(ClaimPurification::class, 'claim_id');
    }

    /**
     * Ekstrak seluruh konteks data mentah TXT, JSON C2 E-Klaim (billing_group, iDRG, selisih biaya),
     * dan komponen tarif top-level agar konsisten di seluruh modul & halaman detail SEP.
     *
     * @return array<string, mixed>
     */
    public function extractTxtContext(): array
    {
        $raw = json_decode((string) $this->raw_record_encrypted, true);
        if (! is_array($raw)) {
            $raw = [];
        }

        $c2String = (string) ($raw['C2'] ?? '');
        $c2Json = [];
        $pos = strpos($c2String, '{');
        if ($pos !== false) {
            $decoded = json_decode(substr($c2String, $pos), true);
            if (is_array($decoded)) {
                $c2Json = $decoded;
            }
        }

        $topLevelAliases = [
            'room_amt' => ['KAMAR_AKOMODASI', 'AKOMODASI', 'KAMAR'],
            'intensive_amt' => ['RAWAT_INTENSIF', 'ICU'],
            'nursing_amt' => ['KEPERAWATAN'],
            'expert_amt' => ['TENAGA_AHLI', 'JASA_MEDIS'],
            'consul_amt' => ['KONSULTASI'],
            'surgical_amt' => ['PROSEDUR_BEDAH', 'BEDAH'],
            'procedure_amt' => ['PROSEDUR_NON_BEDAH', 'NON_BEDAH', 'TINDAKAN'],
            'drug_amt' => ['OBAT', 'OBAT_REGULER'],
            'drug_chronic_amt' => ['OBAT_KRONIS'],
            'drug_chemo_amt' => ['OBAT_KEMOTERAPI', 'KEMOTERAPI'],
            'laboratory_amt' => ['LABORATORIUM', 'LAB'],
            'radiology_amt' => ['RADIOLOGI'],
            'ancillary_amt' => ['PENUNJANG', 'PENUNJANG_MEDIS'],
            'blood_amt' => ['PELAYANAN_DARAH', 'DARAH'],
            'rehab_amt' => ['REHAB_MEDIK', 'REHABILITASI'],
            'consumable_amt' => ['BMHP', 'BHP'],
            'device_amt' => ['ALKES', 'ALAT_KESEHATAN'],
            'device_rent_amt' => ['SEWA_ALAT'],
        ];

        $rawBg = is_array($c2Json['billing_group'] ?? null) ? $c2Json['billing_group'] : [];
        $billingGroup = [];
        foreach ($topLevelAliases as $key => $aliases) {
            $val = (float) ($rawBg[$key] ?? 0);
            if ($val <= 0) {
                foreach ($aliases as $alias) {
                    if (isset($raw[$alias]) && is_numeric($raw[$alias]) && (float) $raw[$alias] > 0) {
                        $val = (float) $raw[$alias];
                        break;
                    }
                }
            }
            $billingGroup[$key] = $val;
        }

        return [
            'raw_record' => $raw,
            'c2' => $c2Json,
            'billing_group' => $billingGroup,
            'idrg' => is_array($c2Json['idrg'] ?? null) ? $c2Json['idrg'] : [],
            'selisih_biaya' => is_array($c2Json['selisih_biaya'] ?? null) ? $c2Json['selisih_biaya'] : [],
            'ventilator' => is_array($c2Json['ventilator'] ?? null) ? $c2Json['ventilator'] : [],
            'kantong_darah' => (int) ($c2Json['kantong_darah'] ?? ($raw['KANTONG_DARAH'] ?? 0)),
            'ambulance_amt' => (float) ($raw['TARIF_AMBULANCE'] ?? $raw['AMBULANS'] ?? $c2Json['ambulance_amt'] ?? $rawBg['ambulance_amt'] ?? 0),
            'top_up' => [
                'sp' => (float) ($raw['TARIF_SP'] ?? 0),
                'sr' => (float) ($raw['TARIF_SR'] ?? 0),
                'si' => (float) ($raw['TARIF_SI'] ?? 0),
                'sd' => (float) ($raw['TARIF_SD'] ?? 0),
                'subacute' => (float) ($raw['TARIF_SUBACUTE'] ?? 0),
                'chronic' => (float) ($raw['TARIF_CHRONIC'] ?? 0),
            ],
        ];
    }
}
