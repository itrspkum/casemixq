<?php

namespace Database\Seeders;

use App\Models\PurificationHoliday;
use Illuminate\Database\Seeder;

class PurificationHolidaySeeder extends Seeder
{
    public function run(): void
    {
        $holidays = [
            // 2025
            ['2025-01-01', 'Tahun Baru 2025 Masehi', 'nasional'],
            ['2025-01-27', 'Isra Mikraj Nabi Muhammad SAW', 'nasional'],
            ['2025-01-29', 'Tahun Baru Imlek 2576 Kongzili', 'nasional'],
            ['2025-03-29', 'Hari Suci Nyepi Tahun Baru Saka 1947', 'nasional'],
            ['2025-03-31', 'Hari Raya Idul Fitri 1446 Hijriah', 'nasional'],
            ['2025-04-01', 'Hari Raya Idul Fitri 1446 Hijriah (Hari ke-2)', 'nasional'],
            ['2025-04-18', 'Wafat Yesus Kristus', 'nasional'],
            ['2025-05-01', 'Hari Buruh Internasional', 'nasional'],
            ['2025-05-12', 'Hari Raya Waisak 2569 BE', 'nasional'],
            ['2025-05-29', 'Kenaikan Yesus Kristus', 'nasional'],
            ['2025-06-01', 'Hari Lahir Pancasila', 'nasional'],
            ['2025-06-06', 'Hari Raya Idul Adha 1446 Hijriah', 'nasional'],
            ['2025-06-27', '1 Muharam Tahun Baru Islam 1447 H', 'nasional'],
            ['2025-08-17', 'Hari Kemerdekaan Republik Indonesia', 'nasional'],
            ['2025-09-05', 'Maulid Nabi Muhammad SAW', 'nasional'],
            ['2025-12-25', 'Hari Raya Natal', 'nasional'],

            // 2026
            ['2026-01-01', 'Tahun Baru 2026 Masehi', 'nasional'],
            ['2026-01-16', 'Isra Mikraj Nabi Muhammad SAW', 'nasional'],
            ['2026-02-17', 'Tahun Baru Imlek 2577 Kongzili', 'nasional'],
            ['2026-03-19', 'Hari Suci Nyepi Tahun Baru Saka 1948', 'nasional'],
            ['2026-03-20', 'Hari Raya Idul Fitri 1447 Hijriah', 'nasional'],
            ['2026-03-21', 'Hari Raya Idul Fitri 1447 Hijriah (Hari ke-2)', 'nasional'],
            ['2026-04-03', 'Wafat Yesus Kristus', 'nasional'],
            ['2026-05-01', 'Hari Buruh Internasional', 'nasional'],
            ['2026-05-14', 'Kenaikan Yesus Kristus', 'nasional'],
            ['2026-05-27', 'Hari Raya Idul Adha 1447 Hijriah', 'nasional'],
            ['2026-05-31', 'Hari Raya Waisak 2570 BE', 'nasional'],
            ['2026-06-01', 'Hari Lahir Pancasila', 'nasional'],
            ['2026-06-16', '1 Muharam Tahun Baru Islam 1448 H', 'nasional'],
            ['2026-08-17', 'Hari Kemerdekaan Republik Indonesia', 'nasional'],
            ['2026-08-25', 'Maulid Nabi Muhammad SAW', 'nasional'],
            ['2026-12-25', 'Hari Raya Natal', 'nasional'],

            // 2027
            ['2027-01-01', 'Tahun Baru 2027 Masehi', 'nasional'],
            ['2027-01-05', 'Isra Mikraj Nabi Muhammad SAW', 'nasional'],
            ['2027-02-06', 'Tahun Baru Imlek 2578 Kongzili', 'nasional'],
            ['2027-03-09', 'Hari Raya Idul Fitri 1448 Hijriah', 'nasional'],
            ['2027-03-10', 'Hari Raya Idul Fitri 1448 Hijriah (Hari ke-2)', 'nasional'],
            ['2027-03-26', 'Wafat Yesus Kristus', 'nasional'],
            ['2027-05-01', 'Hari Buruh Internasional', 'nasional'],
            ['2027-05-06', 'Kenaikan Yesus Kristus', 'nasional'],
            ['2027-05-17', 'Hari Raya Idul Adha 1448 Hijriah', 'nasional'],
            ['2027-05-20', 'Hari Raya Waisak 2571 BE', 'nasional'],
            ['2027-06-01', 'Hari Lahir Pancasila', 'nasional'],
            ['2027-06-06', '1 Muharam Tahun Baru Islam 1449 H', 'nasional'],
            ['2027-08-17', 'Hari Kemerdekaan Republik Indonesia', 'nasional'],
            ['2027-12-25', 'Hari Raya Natal', 'nasional'],
        ];

        foreach ($holidays as [$date, $name, $category]) {
            PurificationHoliday::updateOrCreate(
                ['holiday_date' => $date],
                ['name' => $name, 'category' => $category, 'is_active' => true]
            );
        }
    }
}
