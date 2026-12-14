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

class FinancialMetricsModuleTest extends TestCase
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

    public function test_financial_metrics_pages_calculate_dpjp_arpp_arpv_inacbg_topup_outlier_naik_kelas_and_sanding(): void
    {
        Storage::fake('local');
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        $c2Json = json_encode([
            'billing_group' => [
                'room_amt' => '600000',
                'laboratory_amt' => '150000',
                'drug_amt' => '450000',
            ],
            'selisih_biaya' => [
                'nilai' => '1250000',
                'pembayar' => 'pasien',
                'naik_kelas' => 'Kelas 1 ke VIP',
            ],
            'idrg' => [
                'drg_code' => '1468110',
                'total_tarif' => '4500000',
            ],
        ]);

        $header = "NO_SEP\tNO_KARTU\tNO_RM\tNAMA_PASIEN\tTGL_MASUK\tTGL_KELUAR\tJNS_PELAYANAN\tKLS_RAWAT\tPOLI\tDPJP\tDIAGLIST\tPROCLIST\tINACBG\tSEVERITY\tTARIF_INACBG\tTARIF_SP\tTARIF_RS\tSTATUS_KLAIM\tC2\n";

        $rows = [
            // Pasien 1 RI, naik kelas + billing_group + iDRG + potential top up (Pneumonia J18.9 + E87.6 sev 1)
            "SEP-FM-1\t0001000000001\tRM1\tPasien Satu\t2026-12-01\t2026-12-06\t1\tVIP\tPenyakit Dalam\tdr. Budi, Sp.PD\tJ18.9;E87.6\t87.44\tJ-4-16-I\t1\t3850000\t500000\t4200000\tSUBMITTED\t1#0##{$c2Json}",
            // Pasien 1 kunjungan kedua RJ (cek ARPP vs ARPV berbeda karena 1 pasien 2 kunjungan!)
            "SEP-FM-2\t0001000000001\tRM1\tPasien Satu\t2026-12-10\t2026-12-10\t2\t0\tPoli Penyakit Dalam\tdr. Budi, Sp.PD\tE11.9\t\tQ-5-44-0\t0\t195000\t0\t175000\tDISETUJUI\t",
            // Pasien 2 RI Outlier biaya & LOS 16 hari
            "SEP-FM-3\t0001000000002\tRM2\tPasien Dua\t2026-12-01\t2026-12-16\t1\t3\tJantung\tdr. Agung, Sp.JP\tI21.9\t\tI-4-12-I\t1\t4000000\t0\t9500000\tSUBMITTED\t",
        ];

        $file = UploadedFile::fake()->createWithContent('metrics_test.txt', $header.implode("\n", $rows)."\n");

        $this->actingAs($casemix)->post('/upload-txt', [
            'txt_file' => $file,
            'process_mode' => 'sync',
        ])->assertRedirect();

        // 1. Tarif per DPJP
        $this->actingAs($casemix)->get(route('financial-metrics.dpjp'))
            ->assertOk()
            ->assertSee('dr. Budi, Sp.PD')
            ->assertSee('dr. Agung, Sp.JP');

        // 2. ARPP & ARPV
        $this->actingAs($casemix)->get(route('financial-metrics.arpp-arpv'))
            ->assertOk()
            ->assertSee('ARPP Keseluruhan')
            ->assertSee('ARPV Keseluruhan')
            ->assertSee('Poli Penyakit Dalam');

        // 3. Kunjungan & Biaya per INA-CBG (Rajal/Ranap)
        $this->actingAs($casemix)->get(route('financial-metrics.inacbg'))
            ->assertOk()
            ->assertSee('J-4-16-I')
            ->assertSee('Q-5-44-0')
            ->assertSee('I-4-12-I');

        // 4. Potensi Top Up, Komponen Biaya, Outlier, Naik Kelas, Sanding Sebelum-Sesudah
        $this->actingAs($casemix)->get(route('financial-metrics.topup'))
            ->assertOk()
            ->assertSee('Sanding Sebelum')
            ->assertSee('Kamar / Akomodasi')
            ->assertSee('Kelas 1 ke VIP')
            ->assertSee('SEP-FM-3')
            ->assertSee('Sanding Tarif INA-CBG vs iDRG');

        // 5. Filter per DPJP & Export Excel
        $this->actingAs($casemix)->get(route('financial-metrics.dpjp', ['dpjp_name' => 'dr. Agung, Sp.JP']))
            ->assertOk()
            ->assertSee('dr. Agung, Sp.JP')
            ->assertSee('-Rp 5.500.000')
            ->assertDontSee('Rp 4.045.000');

        $this->actingAs($casemix)->get(route('financial-metrics.export.excel'))->assertOk();
    }
}
