<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimRecommendation extends Model
{
    protected $fillable = [
        'claim_id',
        'import_id',
        'no_sep',
        'issue_type',
        'source_data',
        'finding_reason',
        'evidence_to_check',
        'recommendation',
        'financial_impact',
        'confidence_level',
        'followup_status',
        'assigned_unit',
        'updated_by',
        'followup_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'source_data' => 'array',
            'financial_impact' => 'decimal:2',
            'followup_updated_at' => 'datetime',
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

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
