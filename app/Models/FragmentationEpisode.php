<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FragmentationEpisode extends Model
{
    public const VERIFICATION_STATUSES = [
        'belum_diperiksa' => 'Belum diperiksa',
        'sedang_diverifikasi' => 'Sedang diverifikasi',
        'terindikasi_fragmentasi' => 'Terindikasi fragmentasi',
        'perlu_klarifikasi' => 'Perlu klarifikasi',
        'sudah_diverifikasi' => 'Sudah diverifikasi',
        'selesai' => 'Selesai',
    ];

    protected $fillable = [
        'episode_code',
        'patient_identity_key',
        'no_peserta_masked',
        'no_peserta_hash',
        'no_peserta_encrypted',
        'patient_mrn_masked',
        'patient_mrn_hash',
        'patient_nik_masked',
        'patient_nik_hash',
        'patient_name_masked',
        'patient_name_search',
        'patient_name_encrypted',
        'hospital_code',
        'hospital_name',
        'primary_icd10',
        'primary_icd10_desc',
        'first_visit_date',
        'last_visit_date',
        'visit_count',
        'min_gap_days',
        'max_gap_days',
        'severity_status',
        'detection_label',
        'risk_score',
        'potential_pending_value',
        'verification_status',
        'verifier_name',
        'verified_at',
        'verification_result',
        'verifier_notes',
        'supporting_documents',
        'bpjs_context',
        'ai_analysis',
    ];

    protected $hidden = [
        'no_peserta_encrypted',
        'patient_name_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'first_visit_date' => 'date',
            'last_visit_date' => 'date',
            'verified_at' => 'datetime',
            'potential_pending_value' => 'decimal:2',
            'supporting_documents' => 'array',
            'bpjs_context' => 'array',
            'ai_analysis' => 'array',
            'no_peserta_encrypted' => 'encrypted',
            'patient_name_encrypted' => 'encrypted',
        ];
    }

    public function visits(): HasMany
    {
        return $this->hasMany(FragmentationVisit::class, 'episode_id')->orderBy('service_date')->orderBy('id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(FragmentationStatusLog::class, 'episode_id')->latest('id');
    }

    public function getVerificationStatusLabelAttribute(): string
    {
        return self::VERIFICATION_STATUSES[$this->verification_status] ?? ucfirst(str_replace('_', ' ', $this->verification_status));
    }
}
