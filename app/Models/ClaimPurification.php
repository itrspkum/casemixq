<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimPurification extends Model
{
    public const STATUSES = [
        'BERSIH' => 'Bersih / Siap Aju',
        'PERLU_PERBAIKAN' => 'Perlu Perbaikan',
        'TIDAK_LAYAK_AJU' => 'Risiko Tinggi / Tunda Aju',
    ];

    public const FOLLOWUP_STATUSES = [
        'belum_diperiksa' => 'Belum diperiksa',
        'sedang_diperbaiki' => 'Sedang diperbaiki',
        'siap_diajukan' => 'Siap diajukan',
        'ditunda' => 'Ditunda / Pending Internal',
    ];

    protected $fillable = [
        'claim_id',
        'import_id',
        'no_sep',
        'sep_issue_date',
        'cleanliness_score',
        'purification_status',
        'is_duplicate',
        'duplicate_type',
        'is_incomplete',
        'missing_items',
        'is_holiday_sep',
        'holiday_type',
        'holiday_name',
        'issues',
        'recommendations',
        'followup_status',
        'verifier_name',
        'verified_at',
        'verifier_notes',
    ];

    protected function casts(): array
    {
        return [
            'sep_issue_date' => 'date',
            'is_duplicate' => 'boolean',
            'is_incomplete' => 'boolean',
            'is_holiday_sep' => 'boolean',
            'missing_items' => 'array',
            'issues' => 'array',
            'recommendations' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(CasemixClaim::class, 'claim_id');
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(CasemixImport::class, 'import_id');
    }

    public function getFollowupStatusLabelAttribute(): string
    {
        return self::FOLLOWUP_STATUSES[$this->followup_status] ?? ucfirst(str_replace('_', ' ', $this->followup_status));
    }
}
