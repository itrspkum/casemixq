<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClaimOptimizationStrategy extends Model
{
    protected $fillable = [
        'import_id',
        'strategy_dimension',
        'title',
        'finding',
        'supporting_data',
        'recommendation',
        'responsible_unit',
        'priority',
        'target_days',
        'estimated_financial_impact',
        'affected_claims_count',
        'ai_generated',
    ];

    protected function casts(): array
    {
        return [
            'supporting_data' => 'array',
            'estimated_financial_impact' => 'decimal:2',
            'ai_generated' => 'boolean',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(CasemixImport::class, 'import_id');
    }

    public function actionPlans(): HasMany
    {
        return $this->hasMany(ClaimActionPlan::class, 'strategy_id');
    }
}
