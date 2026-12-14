<?php

namespace Tests\Feature;

use App\Models\CasemixImport;
use App\Models\ClaimActionPlan;
use App\Models\User;
use Database\Seeders\CodingAndTariffReferenceSeeder;
use Database\Seeders\ParserProfileSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebWorkflowTest extends TestCase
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

    public function test_role_based_access_control_and_full_casemix_web_flow(): void
    {
        Storage::fake('local');

        $direksi = User::where('email', 'direksi@casemix.rs')->firstOrFail();
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        // Direksi cannot access Upload TXT or Settings
        $this->actingAs($direksi)->get('/upload-txt')->assertStatus(403);
        $this->actingAs($direksi)->get('/pengaturan')->assertStatus(403);

        // Casemix uploads sample TXT
        $samplePath = base_path('storage/app/samples/sample_eklaim_v5_tab.txt');
        $content = file_get_contents($samplePath);
        $uploadedFile = UploadedFile::fake()->createWithContent('sample_eklaim_v5_tab.txt', $content);

        $response = $this->actingAs($casemix)->post('/upload-txt', [
            'txt_file' => $uploadedFile,
            'process_mode' => 'sync',
        ]);

        $import = CasemixImport::firstOrFail();
        $response->assertRedirect(route('upload.preview', $import));
        $this->assertSame('analyzed', $import->status);
        $this->assertSame(8, $import->processed_rows);

        // Uploading another TXT replaces the previous TXT dataset (only 1 active import)
        $replacementContent = str_replace('0123R0011226V001001', '0123R0011226V999001', $content);
        $newFile = UploadedFile::fake()->createWithContent('replacement.txt', $replacementContent);
        $this->actingAs($casemix)->post('/upload-txt', [
            'txt_file' => $newFile,
            'process_mode' => 'sync',
        ])->assertRedirect();

        $this->assertSame(1, CasemixImport::count());
        $import = CasemixImport::firstOrFail();
        $this->assertSame('replacement.txt', $import->original_filename);

        // All main modules render 200 OK without batch filters
        $this->actingAs($casemix)->get('/dashboard')->assertOk()->assertSee('Dashboard Eksekutif')->assertDontSee('Filter Batch Analisis TXT');
        $this->actingAs($casemix)->get('/analisis-klaim')->assertOk()->assertSee('0123R0011226V999001')->assertDontSee('0123R0011226V001001');
        $this->actingAs($casemix)->get('/prediksi-pending')->assertOk()->assertSee('PERLU VERIFIKASI REKAM MEDIS');
        $this->actingAs($casemix)->get('/claim-optimization')->assertOk()->assertSee('CLAIM OPTIMIZATION STRATEGY');
        $this->actingAs($casemix)->get('/revenue-analyzer')->assertOk()->assertSee('Rekapitulasi Untung / Rugi per Dokter (DPJP)');
        $this->actingAs($casemix)->get('/revenue-analyzer?dpjp_name='.urlencode('dr. Budi Santoso, Sp.PD').'&profit_status=rugi')
            ->assertOk()
            ->assertSee('0123R0011226V999001')
            ->assertDontSee('0123R0011226V001007');
        $this->actingAs($casemix)->get('/revenue-analyzer?dpjp_name='.urlencode('dr. Budi Santoso, Sp.PD').'&profit_status=untung')
            ->assertOk()
            ->assertSee('0123R0011226V001007')
            ->assertDontSee('0123R0011226V999001');
        $this->actingAs($casemix)->get('/analisis-klaim?dpjp_name='.urlencode('dr. Maya Kusuma, Sp.OG').'&profit_status=untung')
            ->assertOk()
            ->assertSee('0123R0011226V001003')
            ->assertDontSee('0123R0011226V999001');
        $this->actingAs($casemix)->get('/analisis-inacbg')->assertOk();
        $this->actingAs($casemix)->get('/action-plan')->assertOk();
        $this->actingAs($casemix)->get('/riwayat-analisis')->assertOk();
        $this->actingAs($casemix)->get('/master-data')->assertOk();
        $this->actingAs($casemix)->get('/laporan-direksi')->assertOk();

        // Action plan status update
        $plan = ClaimActionPlan::firstOrFail();
        $this->actingAs($casemix)->patch(route('action-plans.status', $plan), [
            'status' => 'sedang_dikerjakan',
        ])->assertRedirect();
        $this->assertSame('sedang_dikerjakan', $plan->fresh()->status);

        // 12-Page PDF & Excel downloads work cleanly
        $pdfRes = $this->actingAs($direksi)->get('/laporan-direksi/pdf');
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        $excelRes = $this->actingAs($direksi)->get('/laporan-direksi/excel');
        $excelRes->assertOk();
    }
}
