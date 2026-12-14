<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParserProfile extends Model
{
    protected $fillable = [
        'code',
        'name',
        'version',
        'delimiter',
        'encoding',
        'has_header',
        'diagnosis_separator',
        'procedure_separator',
        'date_format',
        'decimal_separator',
        'signature_headers',
        'column_mapping',
        'description',
        'is_system',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'has_header' => 'boolean',
            'signature_headers' => 'array',
            'column_mapping' => 'array',
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function imports(): HasMany
    {
        return $this->hasMany(CasemixImport::class);
    }
}
