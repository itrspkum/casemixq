<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CodingReference extends Model
{
    protected $fillable = [
        'code_system',
        'code',
        'description_id',
        'description_en',
        'chapter',
        'is_cc',
        'is_mcc',
        'severity_hint',
        'typical_procedures',
        'pending_risk_notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_cc' => 'boolean',
            'is_mcc' => 'boolean',
            'typical_procedures' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
