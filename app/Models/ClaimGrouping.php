<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimGrouping extends Model
{
    protected $fillable = [
        'claim_id',
        'cmg_code',
        'cmg_desc',
        'inacbg_code',
        'inacbg_desc',
        'severity_level',
        'suggested_inacbg_code',
        'suggested_severity_level',
        'grouping_match_status',
        'grouper_notes',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(CasemixClaim::class, 'claim_id');
    }
}
