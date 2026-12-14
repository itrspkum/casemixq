<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimFinancialAnalysis extends Model
{
    protected $fillable = [
        'claim_id',
        'import_id',
        'current_claim_value',
        'approved_value',
        'actual_pending_value',
        'rejected_value',
        'potential_revenue_loss',
        'conservative_optimization',
        'moderate_optimization',
        'potential_after_verification',
        'tariff_gap',
        'recommended_review_type',
        'basis_notes',
    ];

    protected function casts(): array
    {
        return [
            'current_claim_value' => 'decimal:2',
            'approved_value' => 'decimal:2',
            'actual_pending_value' => 'decimal:2',
            'rejected_value' => 'decimal:2',
            'potential_revenue_loss' => 'decimal:2',
            'conservative_optimization' => 'decimal:2',
            'moderate_optimization' => 'decimal:2',
            'potential_after_verification' => 'decimal:2',
            'tariff_gap' => 'decimal:2',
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
