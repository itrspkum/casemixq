<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimTariff extends Model
{
    protected $fillable = [
        'claim_id',
        'tarif_inacbg',
        'tarif_rs',
        'tarif_diff',
        'reference_tariff_min',
        'reference_tariff_max',
        'reference_tariff_expected',
        'claim_value',
        'approved_value',
        'tariff_status',
    ];

    protected function casts(): array
    {
        return [
            'tarif_inacbg' => 'decimal:2',
            'tarif_rs' => 'decimal:2',
            'tarif_diff' => 'decimal:2',
            'reference_tariff_min' => 'decimal:2',
            'reference_tariff_max' => 'decimal:2',
            'reference_tariff_expected' => 'decimal:2',
            'claim_value' => 'decimal:2',
            'approved_value' => 'decimal:2',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(CasemixClaim::class, 'claim_id');
    }
}
