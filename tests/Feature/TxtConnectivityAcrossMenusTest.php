<?php

namespace Tests\Feature;

use App\Models\CasemixClaim;
use App\Models\ClaimPurification;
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

class TxtConnectivityAcrossMenusTest extends TestCase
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

    public function test_encrypted_eklaim_txt_returns_clear_validation_error(): void
    {
        Storage::fake('local');
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        $encrypted = UploadedFile::fake()->createWithContent(
            'encrypted_eklaim.txt',
            "----BEGIN ENCRYPTED DATA----\nSvx2gPDYH3ojn9mrDbxE5zmi4YBFaWk/3Soft9i5Sw==\n----END ENCRYPTED DATA----\n"
        );

        $this->actingAs($casemix)
            ->post('/upload-txt', ['txt_files' => [$encrypted], 'process_mode' => 'sync'])
            ->assertSessionHasErrors('txt_file');
    }

    public function test_multi_file_eklaim_txt_connects_clearly_and_in_detail_across_all_menus(): void
    {
        Storage::fake('local');
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        $c2Json = '1#0##0#0#0.0#2026-10-02 08:00:00#0#08:00:00#08:00:00#00:00:00###' . json_encode([
            'billing_group' => [
                'room_amt' => '600000',
                'consul_amt' => '60000',
                'laboratory_amt' => '250000',
                'drug_amt' => '410000',
            ],
            'idrg' => [
                'mdc_number' => '14',
                'mdc_description' => 'Diseases and Disorders of the Respiratory System',
                'drg_code' => '1468110',
                'drg_description' => 'Respiratory Infections and Inflammation w/ No CC',
                'total_cost_weight' => '0.57',
                'total_tarif' => '4581124',
            ],
        ]);

        // File 1: Rawat Jalan resmi E-Klaim (tanpa kolom POLI, tanggal d/m/Y, DIAGLIST saja)
        $rjHeader = "KODE_RS\tKELAS_RAWAT\tPTD\tADMISSION_DATE\tDISCHARGE_DATE\tDIAGLIST\tPROCLIST\tINACBG\tDESKRIPSI_INACBG\tTARIF_INACBG\tTARIF_RS\tLOS\tNAMA_PASIEN\tMRN\tDPJP\tSEP\tNOKARTU\tKONSULTASI\tOBAT\n";
        $rjRows = [
            "3317038\t3\t2\t01/10/2026\t01/10/2026\tJ06.9\t-\tQ-5-44-0\tPENYAKIT KRONIS KECIL LAIN-LAIN\t196100\t175000\t1\tBUDI SANTOSO\t027420\tdr. Fitri Hariyati, Sp.N\tSEP-CONN-RJ1\t0000092416566\t60000\t115000",
            "3317038\t3\t2\t05/10/2026\t05/10/2026\tJ06.9\t-\tQ-5-44-0\tPENYAKIT KRONIS KECIL LAIN-LAIN\t196100\t180000\t1\tBUDI SANTOSO\t027420\tdr. Fitri Hariyati, Sp.N\tSEP-CONN-RJ2\t0000092416566\t60000\t120000",
        ];

        // File 2: Rawat Inap resmi E-Klaim (dengan C2 JSON)
        $riHeader = "KODE_RS\tKELAS_RAWAT\tPTD\tADMISSION_DATE\tDISCHARGE_DATE\tDIAGLIST\tPROCLIST\tINACBG\tDESKRIPSI_INACBG\tTARIF_INACBG\tTARIF_RS\tLOS\tNAMA_PASIEN\tMRN\tDPJP\tSEP\tNOKARTU\tC2\n";
        $riRows = [
            "3317038\t3\t1\t28/09/2026\t01/10/2026\tJ18.0;E11.9\t87.49;90.59\tJ-4-16-I\tSIMPLE PNEUMONIA\t3613600\t1320000\t4\tARSHAKA FATHAN\t044362\tDR. ERLISA, SP.A\tSEP-CONN-RI1\t0003977112644\t{$c2Json}",
        ];

        $fileRj = UploadedFile::fake()->createWithContent('rajal_okt_2026.txt', $rjHeader.implode("\n", $rjRows)."\n");
        $fileRi = UploadedFile::fake()->createWithContent('ranap_okt_2026.txt', $riHeader.implode("\n", $riRows)."\n");

        $this->actingAs($casemix)
            ->post('/upload-txt', [
                'txt_files' => [$fileRj, $fileRi],
                'process_mode' => 'sync',
            ])
            ->assertRedirect(route('upload.index'));

        $this->assertSame(3, CasemixClaim::count());

        // Pastikan E-Klaim RJ tanpa kolom POLI tidak ditandai inkomplit palsu di Purifikasi
        $rjPurif = ClaimPurification::where('no_sep', 'SEP-CONN-RJ1')->firstOrFail();
        $this->assertFalse($rjPurif->is_incomplete);
        $this->assertSame('BERSIH', $rjPurif->purification_status);

        // Pastikan halaman upload menampilkan kedua file aktif + peta keterhubungan semua menu
        $this->actingAs($casemix)->get(route('upload.index'))
            ->assertOk()
            ->assertSee('rajal_okt_2026.txt')
            ->assertSee('ranap_okt_2026.txt')
            ->assertSee('Peta Keterhubungan Data TXT ke Seluruh Menu Aplikasi');

        // Pastikan banner TXT terhubung + nama kedua file muncul di menu-menu utama
        $routesToCheck = [
            route('dashboard'),
            route('analysis.index'),
            route('pending.index'),
            route('revenue.index'),
            route('fragmentation.index'),
            route('purification.index'),
            route('financial-metrics.dpjp'),
            route('clinical-conditions.dm-amputation'),
            route('tariff-coding.icd10'),
            route('visit-los.radar'),
            route('claim-recap.summary'),
            route('executive.opportunities-risks'),
            route('optimization.index'),
            route('inacbg.index'),
            route('reports.index'),
        ];

        foreach ($routesToCheck as $url) {
            $this->actingAs($casemix)->get($url)
                ->assertOk()
                ->assertSee('rajal_okt_2026.txt')
                ->assertSee('ranap_okt_2026.txt');
        }

        // Pastikan detail SEP menampilkan data lengkap TXT, komponen C2, iDRG, Purifikasi & data mentah
        $riClaim = CasemixClaim::where('no_sep', 'SEP-CONN-RI1')->firstOrFail();
        $this->actingAs($casemix)->get(route('analysis.show', $riClaim))
            ->assertOk()
            ->assertSee('SEP-CONN-RI1')
            ->assertSee('DR. ERLISA, SP.A')
            ->assertSee('1468110')
            ->assertSee('Data Mentah Lengkap Baris TXT Asli')
            ->assertSee('Kamar / Akomodasi');

        // Pastikan top-level billing fallback (KONSULTASI / OBAT) terbaca untuk RJ tanpa C2 JSON
        $rjClaim = CasemixClaim::where('no_sep', 'SEP-CONN-RJ1')->firstOrFail();
        $rjCtx = $rjClaim->extractTxtContext();
        $this->assertSame(60000.0, $rjCtx['billing_group']['consul_amt']);
        $this->assertSame(115000.0, $rjCtx['billing_group']['drug_amt']);
    }
}
