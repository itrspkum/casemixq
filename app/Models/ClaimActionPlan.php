<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimActionPlan extends Model
{
    protected $fillable = [
        'import_id',
        'strategy_id',
        'title',
        'finding',
        'recommendation',
        'pic',
        'priority',
        'target_days',
        'due_date',
        'success_indicator',
        'status',
        'progress_notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(CasemixImport::class, 'import_id');
    }

    public function strategy(): BelongsTo
    {
        return $this->belongsTo(ClaimOptimizationStrategy::class, 'strategy_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
