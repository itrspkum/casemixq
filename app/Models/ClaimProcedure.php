<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimProcedure extends Model
{
    protected $fillable = [
        'claim_id',
        'sequence',
        'icd9cm_code',
        'description',
        'procedure_date',
        'documented_in_report',
        'verification_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'procedure_date' => 'date',
            'documented_in_report' => 'boolean',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(CasemixClaim::class, 'claim_id');
    }
}
