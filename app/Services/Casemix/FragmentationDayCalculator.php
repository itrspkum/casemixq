<?php

namespace App\Services\Casemix;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class FragmentationDayCalculator
{
    /**
     * Hitung selisih hari kalender antara tanggal kunjungan pertama/sebelumnya
     * dan tanggal kunjungan berikutnya (berdasarkan tanggal kalender, bukan jam).
     */
    public function diffCalendarDays(CarbonInterface|string|null $previousDate, CarbonInterface|string|null $nextDate): ?int
    {
        if (blank($previousDate) || blank($nextDate)) {
            return null;
        }

        $prev = $previousDate instanceof CarbonInterface
            ? $previousDate->copy()->startOfDay()
            : Carbon::parse((string) $previousDate)->startOfDay();

        $next = $nextDate instanceof CarbonInterface
            ? $nextDate->copy()->startOfDay()
            : Carbon::parse((string) $nextDate)->startOfDay();

        return (int) $prev->diffInDays($next, false);
    }

    /**
     * Klasifikasikan selisih hari berdasarkan aturan skrining <= 7 hari kalender.
     */
    public function classifyGap(?int $days): string
    {
        if ($days === null) {
            return 'unknown';
        }
        if ($days >= 0 && $days <= 3) {
            return 'range_1_3';
        }
        if ($days >= 4 && $days <= 7) {
            return 'range_4_7';
        }
        if ($days > 7) {
            return 'gt_7';
        }

        return 'invalid_order';
    }

    public function isWithinSevenDays(?int $days): bool
    {
        return $days !== null && $days >= 0 && $days <= 7;
    }

    public function normalizeIdentifier(?string $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $cleaned = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($value)) ?? '');

        return $cleaned !== '' ? $cleaned : null;
    }

    public function hashIdentifier(?string $value): ?string
    {
        $normalized = $this->normalizeIdentifier($value);
        if ($normalized === null) {
            return null;
        }

        return hash('sha256', $normalized);
    }

    public function maskValue(?string $value, int $prefix = 3, int $suffix = 3): ?string
    {
        if (blank($value)) {
            return null;
        }
        $trimmed = trim($value);
        $len = mb_strlen($trimmed);
        if ($len <= ($prefix + $suffix)) {
            return str_repeat('*', $len);
        }

        return mb_substr($trimmed, 0, $prefix)
            .str_repeat('*', max(2, $len - $prefix - $suffix))
            .mb_substr($trimmed, -$suffix);
    }

    public function maskName(?string $name): ?string
    {
        if (blank($name)) {
            return null;
        }

        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $masked = array_map(function (string $part) {
            $len = mb_strlen($part);
            if ($len <= 2) {
                return $part;
            }
            if ($len <= 4) {
                return mb_substr($part, 0, 1).str_repeat('*', $len - 1);
            }

            return mb_substr($part, 0, 2).str_repeat('*', $len - 3).mb_substr($part, -1);
        }, $parts);

        return implode(' ', $masked);
    }
}
