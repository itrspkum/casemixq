<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FragmentationVisit extends Model
{
    protected $fillable = [
        'episode_id',
        'claim_id',
        'import_id',
        'patient_identity_key',
        'no_sep',
        'no_peserta_masked',
        'no_peserta_hash',
        'patient_mrn_masked',
        'patient_mrn_hash',
        'patient_nik_hash',
        'patient_name_masked',
        'patient_name_search',
        'patient_name_encrypted',
        'hospital_code',
        'hospital_name',
        'service_date',
        'sep_date',
        'jenis_pelayanan',
        'poli_name',
        'dpjp_name',
        'primary_icd10',
        'primary_icd10_desc',
        'secondary_icd10_list',
        'claim_value',
        'claim_status',
        'previous_visit_id',
        'previous_no_sep',
        'previous_service_date',
        'days_since_previous',
        'days_from_first_in_chain',
        'status_color',
        'detection_category',
        'detection_reason',
        'missing_fields',
        'is_duplicate_sep',
    ];

    protected $hidden = [
        'patient_name_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'sep_date' => 'date',
            'previous_service_date' => 'date',
            'secondary_icd10_list' => 'array',
            'missing_fields' => 'array',
            'claim_value' => 'decimal:2',
            'is_duplicate_sep' => 'boolean',
            'patient_name_encrypted' => 'encrypted',
        ];
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(FragmentationEpisode::class, 'episode_id');
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(CasemixClaim::class, 'claim_id');
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(CasemixImport::class, 'import_id');
    }

    public function getStatusBadgeLabelAttribute(): string
    {
        return match ($this->status_color) {
            'red' => 'MERAH — Indikasi Fragmentasi',
            'yellow' => 'KUNING — Perlu Verifikasi',
            default => 'HIJAU — Tidak Terindikasi',
        };
    }
}
