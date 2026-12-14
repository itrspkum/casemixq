<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FragmentationStatusLog extends Model
{
    protected $fillable = [
        'episode_id',
        'user_id',
        'officer_name',
        'old_status',
        'new_status',
        'verification_result',
        'notes',
        'supporting_documents',
    ];

    protected function casts(): array
    {
        return [
            'supporting_documents' => 'array',
        ];
    }

    public function episode(): BelongsTo
    {
        return $this->belongsTo(FragmentationEpisode::class, 'episode_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
