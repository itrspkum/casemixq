<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'is_encrypted',
        'group',
        'description',
    ];

    protected $casts = [
        'is_encrypted' => 'boolean',
    ];

    public static function getValue(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        if (! $setting) {
            return $default;
        }

        if ($setting->is_encrypted && filled($setting->value)) {
            try {
                return Crypt::decryptString($setting->value);
            } catch (\Throwable $e) {
                return $default;
            }
        }

        return $setting->value ?? $default;
    }

    public static function setValue(string $key, $value, string $group = 'general', bool $encrypt = false, ?string $description = null): void
    {
        $stored = $value;
        if ($encrypt && filled($value)) {
            $stored = Crypt::encryptString((string) $value);
        }

        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $stored,
                'is_encrypted' => $encrypt,
                'group' => $group,
                'description' => $description,
            ]
        );
    }
}
