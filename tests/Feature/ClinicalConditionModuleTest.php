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

class ClinicalConditionModuleTest extends TestCase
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

    public function test_specific_clinical_conditions_and_procedure_frequency_routes_and_logic(): void
    {
        Storage::fake('local');
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        $header = "NO_SEP\tNO_KARTU\tNO_RM\tNAMA_PASIEN\tTGL_MASUK\tTGL_KELUAR\tJNS_PELAYANAN\tKLS_RAWAT\tPOLI\tDPJP\tDIAGLIST\tPROCLIST\tINACBG\tSEVERITY\tTARIF_INACBG\tTARIF_RS\tSTATUS_KLAIM\n";

        $rows = [
            // 1. Amputasi pada Ulkus DM
            "SEP-DM-AMP\t0001000000111\tRM11\tPasien DM Amp\t2026-12-01\t2026-12-07\t1\t3\tBedah\tdr. Surya, Sp.B\tE11.5;L97\t84.15\tE-1-10-II\t2\t9500000\t8800000\tSUBMITTED",

            // 2. Neuropati DM - Sesuai PNPK (E11.4 + G63.2)
            "SEP-DM-NEU\t0001000000222\tRM12\tPasien Neuropati\t2026-12-02\t2026-12-02\t2\t0\tPoli Saraf\tdr. Sari, Sp.S\tE11.4;G63.2\t\tQ-5-44-0\t0\t195000\t180000\tSUBMITTED",

            // 3. Infeksi Nosokomial (Y95 / T81.4)
            "SEP-HAI-1\t0001000000333\tRM13\tPasien HAI\t2026-12-01\t2026-12-10\t1\t3\tBedah\tdr. Surya, Sp.B\tK35.2;T81.4;Y95\t54.11;47.09\tK-1-13-III\t3\t12000000\t11000000\tSUBMITTED",

            // 4. Apendisitis: Apendektomi sederhana (K35.8 + 47.09) & duplikasi prosedur 47.09 dalam 1 SEP
            "SEP-APP-1\t0001000000444\tRM14\tPasien Apendik\t2026-12-03\t2026-12-06\t1\t3\tBedah\tdr. Surya, Sp.B\tK35.8\t47.09;47.09\tK-1-13-I\t1\t4820000\t4600000\tSUBMITTED",

            // 5. Pengulangan prosedur lintas SEP (pasien sama prosedur 87.03 di 2 SEP berbeda)
            "SEP-PX-1\t0001000000555\tRM15\tPasien CT1\t2026-12-01\t2026-12-01\t2\t0\tPoli Saraf\tdr. Sari, Sp.S\tG43.9\t87.03\tQ-5-44-0\t0\t500000\t450000\tSUBMITTED",
            "SEP-PX-2\t0001000000555\tRM15\tPasien CT2\t2026-12-04\t2026-12-04\t2\t0\tPoli Saraf\tdr. Sari, Sp.S\tG43.9\t87.03\tQ-5-44-0\t0\t500000\t450000\tSUBMITTED",
        ];

        $file = UploadedFile::fake()->createWithContent('clinical_cond.txt', $header.implode("\n", $rows)."\n");

        $this->actingAs($casemix)->post('/upload-txt', [
            'txt_file' => $file,
            'process_mode' => 'sync',
        ])->assertRedirect();

        $this->actingAs($casemix)->get(route('clinical-conditions.dm-amputation'))
            ->assertOk()
            ->assertSee('SEP-DM-AMP')
            ->assertSee('Amputasi Mayor');

        $this->actingAs($casemix)->get(route('clinical-conditions.dm-neuropathy'))
            ->assertOk()
            ->assertSee('SEP-DM-NEU')
            ->assertSee('Sesuai PNPK');

        $this->actingAs($casemix)->get(route('clinical-conditions.hai'))
            ->assertOk()
            ->assertSee('SEP-HAI-1')
            ->assertSee('TERKONFIRMASI HAI');

        $this->actingAs($casemix)->get(route('clinical-conditions.appendicitis'))
            ->assertOk()
            ->assertSee('SEP-HAI-1')
            ->assertSee('SEP-APP-1')
            ->assertSee('Kombinasi Apendektomi + Laparotomi');

        $this->actingAs($casemix)->get(route('clinical-conditions.procedure-frequency'))
            ->assertOk()
            ->assertSee('SEP-APP-1')
            ->assertSee('47.09')
            ->assertSee('87.03');
    }
}
