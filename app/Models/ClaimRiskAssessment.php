<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimRiskAssessment extends Model
{
    protected $fillable = [
        'claim_id',
        'import_id',
        'pending_risk_score',
        'risk_category',
        'is_actual_pending',
        'verification_label',
        'primary_pending_type',
        'risk_categories_triggered',
        'risk_factors',
        'mismatched_data',
        'required_documents',
        'prevention_recommendation',
        'priority',
        'ai_summary',
    ];

    protected function casts(): array
    {
        return [
            'is_actual_pending' => 'boolean',
            'risk_categories_triggered' => 'array',
            'risk_factors' => 'array',
            'mismatched_data' => 'array',
            'required_documents' => 'array',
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
}
