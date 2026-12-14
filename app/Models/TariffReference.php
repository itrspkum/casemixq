<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TariffReference extends Model
{
    protected $fillable = [
        'inacbg_code',
        'description',
        'service_type',
        'hospital_class',
        'regional',
        'kelas_rawat',
        'severity_level',
        'tariff_amount',
        'effective_year',
        'source_regulation',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tariff_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
