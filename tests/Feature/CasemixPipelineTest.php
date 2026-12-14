<?php

namespace Tests\Feature;

use App\Models\CasemixImport;
use App\Models\User;
use App\Services\Casemix\ClaimIngestionService;
use Database\Seeders\CodingAndTariffReferenceSeeder;
use Database\Seeders\ParserProfileSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CasemixPipelineTest extends TestCase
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
        ]);
    }

    public function test_full_txt_upload_to_analysis_pending_revenue_strategy_pipeline(): void
    {
        Storage::fake('local');

        $txtContent = "# E-KLAIM v5.8 Export\n"
            . "NO_SEP\tNO_KARTU\tNAMA_PASIEN\tTGL_MASUK\tTGL_KELUAR\tJNS_PELAYANAN\tKLS_RAWAT\tPOLI\tDPJP\tDIAG_UTAMA\tDIAG_SEKUNDER\tPROSEDUR\tKODE_INACBG\tDESKRIPSI_INACBG\tSEVERITY\tTARIF_INACBG\tTARIF_RS\tSTATUS_KLAIM\tKET_PENDING\n"
            . "0123R0011226V000101\t0001112223334\tPasien Satu\t2026-11-01\t2026-11-07\t1\t3\tPenyakit Dalam\tdr. Budi, Sp.PD\tJ18.9\tE87.6;D64.9\t87.44\tJ-4-16-I\tPneumonia Ringan\t1\t3850000\t6200000\tSUBMITTED\t\n"
            . "0123R0011226V000102\t0001112223335\tPasien Dua\t2026-11-02\t2026-11-06\t1\t3\tSaraf\tdr. Sari, Sp.S\tI63.9\tI10\t\tI-4-10-II\tStroke Iskemik Sedang\t2\t7120000\t6900000\tPENDING\tMenunggu hasil CT Scan Kepala\n"
            . "0123R0011226V000103\t0001112223336\tPasien Tiga\t2026-11-03\t2026-11-05\t1\t3\tKebidanan\tdr. Maya, Sp.OG\tO82.9\t\t\tO-6-10-I\tOperasi Caesar Ringan\t1\t5650000\t5400000\tSUBMITTED\t\n"
            . "0123R0011226V000104\t0001112223337\tPasien Empat\t2026-11-04\t2026-11-04\t2\t0\tPoli Penyakit Dalam\tdr. Budi, Sp.PD\tE11.9\tI10\t\tQ-5-44-0\tPenyakit Kronis RJ\t0\t195000\t180000\tDISETUJUI\t\n";

        $path = 'casemix_uploads/test_eklaim.txt';
        Storage::disk('local')->put($path, $txtContent);

        $user = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        $import = CasemixImport::create([
            'user_id' => $user->id,
            'batch_code' => 'BATCH-TEST-001',
            'original_filename' => 'test_eklaim.txt',
            'stored_path' => $path,
            'file_hash' => hash('sha256', $txtContent),
            'file_size' => strlen($txtContent),
            'status' => 'pending',
        ]);

        $service = app(ClaimIngestionService::class);
        $processed = $service->processImport($import);

        $this->assertSame('analyzed', $processed->status);
        $this->assertSame(100, $processed->progress_percent);
        $this->assertSame(4, $processed->processed_rows);
        $this->assertSame(4, $processed->claims()->count());

        // Check Pneumonia severity mismatch & optimization potential
        $pneumonia = $processed->claims()->where('no_sep', '0123R0011226V000101')->firstOrFail();
        $this->assertSame(2, $pneumonia->grouping->suggested_severity_level);
        $this->assertGreaterThan(0, (float) $pneumonia->financialAnalysis->potential_after_verification);
        $this->assertSame('PERLU VERIFIKASI REKAM MEDIS', $pneumonia->riskAssessment->verification_label);

        // Check Actual Pending separation
        $stroke = $processed->claims()->where('no_sep', '0123R0011226V000102')->firstOrFail();
        $this->assertTrue($stroke->riskAssessment->is_actual_pending);
        $this->assertSame('pending_actual', $stroke->claim_status);

        // Check O82.9 missing procedure 74.x recommendation
        $sc = $processed->claims()->where('no_sep', '0123R0011226V000103')->firstOrFail();
        $this->assertTrue($sc->recommendations()->where('issue_type', 'ketidaksesuaian_diagnosis_dan_tindakan')->exists());

        // Check 10 optimization strategies and action plans generated
        $this->assertCount(10, $processed->optimizationStrategies);
        $this->assertGreaterThan(0, $processed->actionPlans()->count());
        $this->assertNotEmpty($processed->ai_executive_summary['narrative']);
    }
}
