<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimDiagnosis extends Model
{
    protected $fillable = [
        'claim_id',
        'sequence',
        'is_primary',
        'icd10_code',
        'description',
        'diagnosis_type',
        'documented_in_resume',
        'verification_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'documented_in_resume' => 'boolean',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(CasemixClaim::class, 'claim_id');
    }
}
