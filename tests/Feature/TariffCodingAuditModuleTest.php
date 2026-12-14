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

class TariffCodingAuditModuleTest extends TestCase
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

    public function test_tariff_coding_audit_detects_icd10_rules_and_billing_crosschecks(): void
    {
        Storage::fake('local');
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        $c2SurgeryBloodMismatch = json_encode([
            'billing_group' => [
                'surgical_amt' => '2500000',
                'procedure_amt' => '450000',
                'radiology_amt' => '300000',
                'blood_amt' => '700000',
                'device_rent_amt' => '800000',
            ],
            'kantong_darah' => '2',
            'ventilator' => ['use_ind' => '1'],
        ]);

        $c2Matched = json_encode([
            'billing_group' => [
                'surgical_amt' => '1800000',
                'radiology_amt' => '250000',
                'blood_amt' => '350000',
            ],
            'kantong_darah' => '1',
        ]);

        $header = "NO_SEP\tNO_KARTU\tNO_RM\tNAMA_PASIEN\tTGL_MASUK\tTGL_KELUAR\tJNS_PELAYANAN\tKLS_RAWAT\tPOLI\tDPJP\tDIAGLIST\tPROCLIST\tINACBG\tSEVERITY\tTARIF_INACBG\tTARIF_RS\tSTATUS_KLAIM\tC2\n";

        $rows = [
            // 1. Kode gabung (I10 + N18.5) + Excludes (E10 + E11) + Urutan (R50.9 sebagai utama) + Biaya bedah/darah/radiologi/ventilator ada tapi PROCLIST kosong!
            "SEP-TC-1\t0001000000101\tRMTC1\tPasien Audit 1\t2026-12-01\t2026-12-05\t1\t3\tPenyakit Dalam\tdr. Budi, Sp.PD\tR50.9;I10;N18.5;E10.9;E11.9\t\tE-4-10-II\t2\t4500000\t4750000\tSUBMITTED\t1#0##{$c2SurgeryBloodMismatch}",

            // 2. Kode & tarif selaras (bedah 47.09, radiologi 87.44, darah 99.04)
            "SEP-TC-2\t0001000000102\tRMTC2\tPasien Audit 2\t2026-12-02\t2026-12-06\t1\t3\tBedah\tdr. Surya, Sp.B\tK35.8\t47.09;87.44;99.04\tK-1-13-I\t1\t4820000\t4200000\tSUBMITTED\t1#0##{$c2Matched}",
        ];

        $file = UploadedFile::fake()->createWithContent('tariff_coding.txt', $header.implode("\n", $rows)."\n");

        $this->actingAs($casemix)->post('/upload-txt', [
            'txt_file' => $file,
            'process_mode' => 'sync',
        ])->assertRedirect();

        // 1. Audit Koding ICD-10
        $this->actingAs($casemix)->get(route('tariff-coding.icd10'))
            ->assertOk()
            ->assertSee('SEP-TC-1')
            ->assertSee('I12.x')
            ->assertSee('Excludes1')
            ->assertSee('Urutan');

        // 2. Bedah / Operasi
        $this->actingAs($casemix)->get(route('tariff-coding.surgery'))
            ->assertOk()
            ->assertSee('SEP-TC-1')
            ->assertSee('Biaya Ada, Kode Tindakan Kosong')
            ->assertSee('SEP-TC-2')
            ->assertSee('Sesuai (Kode &amp; Tarif Selaras)', false);

        // 3. Prosedur Non-Bedah
        $this->actingAs($casemix)->get(route('tariff-coding.non-surgery'))
            ->assertOk()
            ->assertSee('SEP-TC-1');

        // 4. Pelayanan Darah
        $this->actingAs($casemix)->get(route('tariff-coding.blood'))
            ->assertOk()
            ->assertSee('SEP-TC-1')
            ->assertSee('2 kantong darah')
            ->assertSee('SEP-TC-2');

        // 5. Radiologi, Sewa Alat & Cross-Check + Export Excel
        $this->actingAs($casemix)->get(route('tariff-coding.cross-check'))
            ->assertOk()
            ->assertSee('Radiologi &amp; Pencitraan', false)
            ->assertSee('Sewa Alat &amp; Alat Khusus', false)
            ->assertSee('SEP-TC-1');

        $this->actingAs($casemix)->get(route('tariff-coding.export.excel'))->assertOk();
    }
}
