<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\CodingAndTariffReferenceSeeder;
use Database\Seeders\ParserProfileSeeder;
use Database\Seeders\PurificationHolidaySeeder;
use Database\Seeders\RoleAndUserSeeder;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VisitLosModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RoleAndUserSeeder::class,
            ParserProfileSeeder::class,
            CodingAndTariffReferenceSeeder::class,
            SystemSettingSeeder::class,
            PurificationHolidaySeeder::class,
        ]);
    }

    public function test_visit_and_los_analysis_modules_detect_all_patterns(): void
    {
        Storage::fake('local');
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        $header = "NO_SEP\tNO_KARTU\tNO_RM\tNAMA_PASIEN\tTGL_MASUK\tTGL_KELUAR\tJNS_PELAYANAN\tKLS_RAWAT\tPOLI\tDPJP\tDIAGLIST\tPROCLIST\tINACBG\tSEVERITY\tTARIF_INACBG\tTARIF_RS\tSTATUS_KLAIM\n";

        $rows = [
            // 1. Readmisi RI: Pasien A RI ke-1 (1-5 Des), lalu RI ke-2 (12-23 Des, LOS 12 hari, Severity 3 Berat) -> Readmisi + Kontrol Pasca RI
            "SEP-VL-RI1\t0002000000001\tRMVL1\tPasien Readmisi\t2026-12-01\t2026-12-05\t1\t3\tJantung\tdr. Agung, Sp.JP\tI50.0\t\tI-4-12-I\t1\t4200000\t4000000\tSUBMITTED",
            "SEP-VL-RI2\t0002000000001\tRMVL1\tPasien Readmisi\t2026-12-12\t2026-12-23\t1\t3\tJantung\tdr. Agung, Sp.JP\tI50.0;J96.0\t96.71\tI-4-12-III\t3\t8640000\t9100000\tSUBMITTED",
            // Kontrol pasca RI (26 Des -> 3 hari setelah pulang 23 Des, dan PRB gagal jantung I50.0)
            "SEP-VL-CTRL\t0002000000001\tRMVL1\tPasien Readmisi\t2026-12-26\t2026-12-26\t2\t0\tPoli Jantung\tdr. Agung, Sp.JP\tI50.0\t\tQ-5-44-0\t0\t195000\t175000\tSUBMITTED",

            // 2. Konsul Internal RJ (pasien B tanggal sama ke 2 poli berbeda) + KNS (R50.9)
            "SEP-VL-KI1\t0002000000002\tRMVL2\tPasien Konsul\t2026-12-03\t2026-12-03\t2\t0\tPoli Dalam\tdr. Budi, Sp.PD\tR50.9\t\tQ-5-44-0\t0\t195000\t180000\tSUBMITTED",
            "SEP-VL-KI2\t0002000000002\tRMVL2\tPasien Konsul\t2026-12-03\t2026-12-03\t2\t0\tPoli Paru\tdr. Dina, Sp.P\tJ06.9\t\tQ-5-44-0\t0\t195000\t180000\tSUBMITTED",

            // 3. Keparahan Ringan (Sev 1) dengan LOS panjang (8 hari)
            "SEP-VL-MILD\t0002000000003\tRMVL3\tPasien Ringan Lama\t2026-12-01\t2026-12-08\t1\t3\tPenyakit Dalam\tdr. Budi, Sp.PD\tJ18.9;E87.6\t\tJ-4-16-I\t1\t3850000\t5200000\tSUBMITTED",

            // 4. Ranap 1 Hari + LOS Rendah + Keparahan Berat (Sev 3)
            "SEP-VL-1DAY\t0002000000004\tRMVL4\tPasien 1 Hari\t2026-12-04\t2026-12-04\t1\t3\tSaraf\tdr. Sari, Sp.S\tI63.9\t\tI-4-10-III\t3\t9500000\t3200000\tSUBMITTED",

            // 5. Sesi Terapi Hemodialisis
            "SEP-VL-HD\t0002000000005\tRMVL5\tPasien HD\t2026-12-05\t2026-12-05\t2\t0\tPoli Hemodialisis\tdr. Agus, Sp.PD\tN18.5\t39.95\tN-3-15-0\t0\t980000\t950000\tDISETUJUI",
        ];

        $file = UploadedFile::fake()->createWithContent('visit_los.txt', $header.implode("\n", $rows)."\n");

        $this->actingAs($casemix)->post('/upload-txt', [
            'txt_file' => $file,
            'process_mode' => 'sync',
        ])->assertRedirect();

        // 1. Radar Berisiko, Readmisi, Konsul Internal, Kontrol Pasca RI, KNS, PRB, Kajian Ketidaksesuaian
        $this->actingAs($casemix)->get(route('visit-los.radar'))
            ->assertOk()
            ->assertSee('SEP-VL-RI2')
            ->assertSee('Readmisi RI')
            ->assertSee('Kontrol Pasca RI')
            ->assertSee('SEP-VL-CTRL')
            ->assertSee('Konsul Internal')
            ->assertSee('SEP-VL-KI1')
            ->assertSee('Kandidat PRB');

        // 2. Tingkat Keparahan 3 (Berat) & LOS Tinggi
        $this->actingAs($casemix)->get(route('visit-los.severity-high-los'))
            ->assertOk()
            ->assertSee('SEP-VL-RI2')
            ->assertSee('Severity 3 (Berat)')
            ->assertSee('LOS Tinggi');

        // 3. Keparahan Ringan & LOS Rendah
        $this->actingAs($casemix)->get(route('visit-los.mild-low-los'))
            ->assertOk()
            ->assertSee('SEP-VL-MILD')
            ->assertSee('SEP-VL-1DAY');

        // 4. Rawat Inap 1 Hari & Sesi Terapi
        $this->actingAs($casemix)->get(route('visit-los.one-day-therapy'))
            ->assertOk()
            ->assertSee('SEP-VL-1DAY')
            ->assertSee('SEP-VL-HD')
            ->assertSee('Hemodialisis');

        // 5. Export Excel
        $this->actingAs($casemix)->get(route('visit-los.export.excel'))->assertOk();
    }
}
