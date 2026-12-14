<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurificationHoliday extends Model
{
    protected $fillable = [
        'holiday_date',
        'name',
        'category',
        'is_active',
    ];

    protected $casts = [
            'holiday_date' => 'date',
            'is_active' => 'boolean',
        ];
}
