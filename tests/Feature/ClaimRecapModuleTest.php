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

class ClaimRecapModuleTest extends TestCase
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

    public function test_claim_recap_summary_cmg_resources_and_explorer_work(): void
    {
        Storage::fake('local');
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        $c2Res1 = json_encode([
            'billing_group' => [
                'device_amt' => '500000',
                'consumable_amt' => '250000',
                'blood_amt' => '350000',
                'drug_amt' => '400000',
                'drug_chronic_amt' => '150000',
            ],
            'kantong_darah' => '2',
            'ambulance_amt' => '300000',
        ]);

        $header = "NO_SEP\tNO_KARTU\tNO_RM\tNAMA_PASIEN\tTGL_MASUK\tTGL_KELUAR\tJNS_PELAYANAN\tKLS_RAWAT\tPOLI\tDPJP\tDIAGLIST\tPROCLIST\tINACBG\tSEVERITY\tTARIF_INACBG\tTARIF_RS\tSTATUS_KLAIM\tC2\n";

        $rows = [
            "SEP-RC-1\t0003000000001\tRMRC1\tPasien Rekap 1\t2026-10-15\t2026-10-20\t1\t3\tPenyakit Dalam\tdr. Budi, Sp.PD\tJ18.9\t99.04\tJ-4-16-I\t1\t3850000\t4200000\tSUBMITTED\t1#0##{$c2Res1}",
            "SEP-RC-2\t0003000000001\tRMRC1\tPasien Rekap 1\t2026-11-10\t2026-11-12\t1\t3\tJantung\tdr. Agung, Sp.JP\tI50.0\t\tI-4-12-II\t2\t5200000\t4900000\tDISETUJUI\t",
            "SEP-RC-3\t0003000000002\tRMRC2\tPasien Rekap 2\t2026-12-01\t2026-12-01\t2\t0\tPoli Dalam\tdr. Budi, Sp.PD\tE11.9\t\tQ-5-44-0\t0\t195000\t175000\tDISETUJUI\t",
        ];

        $file = UploadedFile::fake()->createWithContent('recap_test.txt', $header.implode("\n", $rows)."\n");

        $this->actingAs($casemix)->post('/upload-txt', [
            'txt_file' => $file,
            'process_mode' => 'sync',
        ])->assertRedirect();

        // 1. Ringkasan Data & Tren Multi-Bulan (2026-10, 2026-11, 2026-12)
        $this->actingAs($casemix)->get(route('claim-recap.summary'))
            ->assertOk()
            ->assertSee('2026-10')
            ->assertSee('2026-11')
            ->assertSee('2026-12');

        // 2. Pasien per Kasus CMG (J, I, Q)
        $this->actingAs($casemix)->get(route('claim-recap.cmg'))
            ->assertOk()
            ->assertSee('Sistem Pernapasan')
            ->assertSee('Sistem Kardiovaskular');

        // 3. Rekap Pengajuan (Alkes, Ambulans, Darah, Obat)
        $this->actingAs($casemix)->get(route('claim-recap.submissions'))
            ->assertOk()
            ->assertSee('SEP-RC-1')
            ->assertSee('2 kantong');

        // 4. Jelajah Data dengan filter CMG=J
        $this->actingAs($casemix)->get(route('claim-recap.explore', ['cmg_code' => 'J']))
            ->assertOk()
            ->assertSee('SEP-RC-1')
            ->assertDontSee('SEP-RC-3');

        // 5. Export Excel
        $this->actingAs($casemix)->get(route('claim-recap.export.excel'))->assertOk();
    }
}
