<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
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

class ExecutiveAnalyticsModuleTest extends TestCase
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

    public function test_executive_analytics_pages_filters_bed_capacity_and_excel_export(): void
    {
        Storage::fake('local');
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        $header = "NO_SEP\tNO_KARTU\tNO_RM\tNAMA_PASIEN\tTGL_MASUK\tTGL_KELUAR\tJNS_PELAYANAN\tKLS_RAWAT\tPOLI\tDPJP\tDIAGLIST\tPROCLIST\tINACBG\tSEVERITY\tTARIF_INACBG\tTARIF_RS\tSTATUS_KLAIM\n";

        $rows = [
            "SEP-EX-1\t0005000000001\tRMEX1\tPasien Eksekutif 1\t2026-11-01\t2026-11-10\t1\t3\tPenyakit Dalam\tdr. Budi, Sp.PD\tJ18.9;I10\t99.04;87.44\tJ-4-16-III\t3\t6500000\t9200000\tPENDING",
            "SEP-EX-2\t0005000000002\tRMEX2\tPasien Eksekutif 2\t2026-11-05\t2026-11-08\t1\t2\tJantung\tdr. Agung, Sp.JP\tI50.0;E11.9\t88.72\tI-4-12-II\t2\t5800000\t4600000\tDISETUJUI",
            "SEP-EX-3\t0005000000003\tRMEX3\tPasien Eksekutif 3\t2026-12-01\t2026-12-01\t2\t0\tPoli Dalam\tdr. Budi, Sp.PD\tE11.9\t\tQ-5-44-0\t0\t195000\t165000\tDISETUJUI",
        ];

        $file = UploadedFile::fake()->createWithContent('executive_test.txt', $header.implode("\n", $rows)."\n");

        $this->actingAs($casemix)->post('/upload-txt', [
            'txt_file' => $file,
            'process_mode' => 'sync',
        ])->assertRedirect();

        // 1. Ikhtisar Peluang & Risiko (Rp)
        $this->actingAs($casemix)->get(route('executive.opportunities-risks'))
            ->assertOk()
            ->assertSee('Ikhtisar Peluang')
            ->assertSee('SEP-EX-1');

        // 2. Kinerja Keuangan, DPJP & Okupansi
        $this->actingAs($casemix)->get(route('executive.financial-performance'))
            ->assertOk()
            ->assertSee('dr. Budi, Sp.PD')
            ->assertSee('dr. Agung, Sp.JP')
            ->assertSee('Okupansi Rawat Inap');

        // Update kapasitas tempat tidur (TT) untuk BOR
        $this->actingAs($casemix)->post(route('executive.bed-capacity.update'), [
            'bed_capacity' => 250,
        ])->assertRedirect(route('executive.financial-performance'));

        $this->assertSame('250', SystemSetting::getValue('hospital_bed_count'));

        // 3. Analisis Pola LOS
        $this->actingAs($casemix)->get(route('executive.los-patterns'))
            ->assertOk()
            ->assertSee('Analisis Pola Length of Stay')
            ->assertSee('> 7 Hari');

        // 4. Analisis Pola Diagnosis & Prosedur (plus filter DPJP)
        $this->actingAs($casemix)->get(route('executive.diagnosis-patterns', ['dpjp_name' => 'dr. Agung, Sp.JP']))
            ->assertOk()
            ->assertSee('I50.0')
            ->assertSee('88.72')
            ->assertDontSee('99.04');

        // 5. Export Excel Analisis Eksekutif
        $this->actingAs($casemix)->get(route('executive.export.excel'))->assertOk();
    }
}
