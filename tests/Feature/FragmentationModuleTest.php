<?php

namespace Tests\Feature;

use App\Models\CasemixImport;
use App\Models\FragmentationEpisode;
use App\Models\FragmentationNotification;
use App\Models\FragmentationStatusLog;
use App\Models\FragmentationVisit;
use App\Models\User;
use App\Services\Casemix\FragmentationDayCalculator;
use Database\Seeders\CodingAndTariffReferenceSeeder;
use Database\Seeders\ParserProfileSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FragmentationModuleTest extends TestCase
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

    public function test_calendar_day_calculator_handles_exact_7_day_boundary(): void
    {
        $calc = app(FragmentationDayCalculator::class);

        $this->assertSame(1, $calc->diffCalendarDays('2026-12-01', '2026-12-02'));
        $this->assertSame(3, $calc->diffCalendarDays('2026-12-01', '2026-12-04'));
        $this->assertSame(4, $calc->diffCalendarDays('2026-12-01', '2026-12-05'));
        $this->assertSame(7, $calc->diffCalendarDays('2026-12-01', '2026-12-08'));
        $this->assertSame(8, $calc->diffCalendarDays('2026-12-01', '2026-12-09'));
        $this->assertSame(11, $calc->diffCalendarDays('2026-12-01', '2026-12-12'));

        $this->assertTrue($calc->isWithinSevenDays(0));
        $this->assertTrue($calc->isWithinSevenDays(1));
        $this->assertTrue($calc->isWithinSevenDays(3));
        $this->assertTrue($calc->isWithinSevenDays(7));
        $this->assertFalse($calc->isWithinSevenDays(8));
        $this->assertFalse($calc->isWithinSevenDays(11));
    }

    public function test_all_fragmentation_scenarios_and_boundaries(): void
    {
        Storage::fake('local');
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        $header = "NO_SEP\tNO_KARTU\tNO_RM\tNAMA_PASIEN\tKODE_RS\tNAMA_RS\tTGL_PELAYANAN\tTGL_SEP\tJNS_PELAYANAN\tPOLI\tDPJP\tDIAG_UTAMA\tTARIF_INACBG\tTARIF_RS\tSTATUS_KLAIM\n";

        $rows = [
            // Pasien A (Simulasi): 1 Des & 5 Des 2026, selisih 4 hari, J06.9, RS Contoh -> MERAH
            "SEP-A1\t0001234567890\tRMA1\tPasien A\tRS_CONTOH\tRS Contoh\t2026-12-01\t2026-12-01\t2\tPoli Umum\tdr. Andi\tJ06.9\t195000\t180000\tSUBMITTED",
            "SEP-A2\t0001234567890\tRMA1\tPasien A\tRS_CONTOH\tRS Contoh\t2026-12-05\t2026-12-05\t2\tPoli Umum\tdr. Andi\tJ06.9\t195000\t185000\tSUBMITTED",

            // Pasien B (Simulasi): 1 Des & 12 Des 2026, selisih 11 hari, J06.9, RS Contoh -> HIJAU
            "SEP-B1\t0009876543210\tRMB1\tPasien B\tRS_CONTOH\tRS Contoh\t2026-12-01\t2026-12-01\t2\tPoli Umum\tdr. Andi\tJ06.9\t195000\t175000\tSUBMITTED",
            "SEP-B2\t0009876543210\tRMB1\tPasien B\tRS_CONTOH\tRS Contoh\t2026-12-12\t2026-12-12\t2\tPoli Umum\tdr. Andi\tJ06.9\t195000\t175000\tSUBMITTED",

            // Pasien C (Simulasi): berjarak 3 hari, diagnosis berbeda -> KUNING (PERLU ANALISIS MANUAL)
            "SEP-C1\t0003334445556\tRMC1\tPasien C\tRS_CONTOH\tRS Contoh\t2026-12-01\t2026-12-01\t2\tPoli Dalam\tdr. Budi\tE11.9\t195000\t190000\tSUBMITTED",
            "SEP-C2\t0003334445556\tRMC1\tPasien C\tRS_CONTOH\tRS Contoh\t2026-12-04\t2026-12-04\t2\tPoli Mata\tdr. Citra\tH25.9\t195000\t180000\tSUBMITTED",

            // Uji batas selisih 1 hari -> MERAH (1-3 hari)
            "SEP-1D-1\t0001000000001\tRM1D\tPasien 1 Hari\tRS_CONTOH\tRS Contoh\t2026-12-01\t2026-12-01\t2\tPoli Anak\tdr. Rina\tA09\t180000\t170000\tSUBMITTED",
            "SEP-1D-2\t0001000000001\tRM1D\tPasien 1 Hari\tRS_CONTOH\tRS Contoh\t2026-12-02\t2026-12-02\t2\tPoli Anak\tdr. Rina\tA09\t180000\t170000\tSUBMITTED",

            // Uji batas selisih 3 hari -> MERAH (1-3 hari)
            "SEP-3D-1\t0001000000003\tRM3D\tPasien 3 Hari\tRS_CONTOH\tRS Contoh\t2026-12-01\t2026-12-01\t2\tPoli Anak\tdr. Rina\tJ00\t180000\t170000\tSUBMITTED",
            "SEP-3D-2\t0001000000003\tRM3D\tPasien 3 Hari\tRS_CONTOH\tRS Contoh\t2026-12-04\t2026-12-04\t2\tPoli Anak\tdr. Rina\tJ00\t180000\t170000\tSUBMITTED",

            // Uji batas tepat 7 hari -> MERAH (4-7 hari)
            "SEP-7D-1\t0001000000007\tRM7D\tPasien 7 Hari\tRS_CONTOH\tRS Contoh\t2026-12-01\t2026-12-01\t2\tPoli Saraf\tdr. Sari\tG43.9\t200000\t190000\tSUBMITTED",
            "SEP-7D-2\t0001000000007\tRM7D\tPasien 7 Hari\tRS_CONTOH\tRS Contoh\t2026-12-08\t2026-12-08\t2\tPoli Saraf\tdr. Sari\tG43.9\t200000\t190000\tSUBMITTED",

            // Uji batas tepat 8 hari -> HIJAU (> 7 hari)
            "SEP-8D-1\t0001000000008\tRM8D\tPasien 8 Hari\tRS_CONTOH\tRS Contoh\t2026-12-01\t2026-12-01\t2\tPoli Saraf\tdr. Sari\tG43.9\t200000\t190000\tSUBMITTED",
            "SEP-8D-2\t0001000000008\tRM8D\tPasien 8 Hari\tRS_CONTOH\tRS Contoh\t2026-12-09\t2026-12-09\t2\tPoli Saraf\tdr. Sari\tG43.9\t200000\t190000\tSUBMITTED",

            // Uji Rumah Sakit berbeda -> HIJAU
            "SEP-RS-1\t0001000000099\tRMRS\tPasien Beda RS\tRS_CONTOH\tRS Contoh\t2026-12-01\t2026-12-01\t2\tPoli Umum\tdr. Andi\tJ06.9\t195000\t170000\tSUBMITTED",
            "SEP-RS-2\t0001000000099\tRMRS\tPasien Beda RS\tRS_LAIN\tRS Lain\t2026-12-03\t2026-12-03\t2\tPoli Umum\tdr. Eka\tJ06.9\t195000\t170000\tSUBMITTED",

            // Uji lebih dari dua kunjungan berulang (1 Des, 5 Des, 8 Des) -> 3 kunjungan dalam 1 episode MERAH
            "SEP-3V-1\t0001000000333\tRM3V\tPasien 3 Kunjungan\tRS_CONTOH\tRS Contoh\t2026-12-01\t2026-12-01\t2\tPoli Paru\tdr. Dina\tJ44.9\t210000\t200000\tSUBMITTED",
            "SEP-3V-2\t0001000000333\tRM3V\tPasien 3 Kunjungan\tRS_CONTOH\tRS Contoh\t2026-12-05\t2026-12-05\t2\tPoli Paru\tdr. Dina\tJ44.9\t210000\t200000\tSUBMITTED",
            "SEP-3V-3\t0001000000333\tRM3V\tPasien 3 Kunjungan\tRS_CONTOH\tRS Contoh\t2026-12-08\t2026-12-08\t2\tPoli Paru\tdr. Dina\tJ44.9\t210000\t200000\tSUBMITTED",

            // Uji data pasien tidak lengkap (hanya nama tanpa No BPJS/RM/NIK) -> KUNING (data tidak lengkap)
            "SEP-INC-1\t\t\tHanya Nama Pasien\tRS_CONTOH\tRS Contoh\t2026-12-02\t2026-12-02\t2\tPoli Umum\tdr. Andi\tJ06.9\t195000\t170000\tSUBMITTED",
        ];

        $content1 = $header.implode("\n", $rows)."\n";
        $file1 = UploadedFile::fake()->createWithContent('batch_frag_1.txt', $content1);

        // File kedua untuk uji multi-file upload sekaligus + duplikat No SEP (SEP-A2 muncul lagi di file 2)
        $rows2 = [
            "SEP-A2\t0001234567890\tRMA1\tPasien A\tRS_CONTOH\tRS Contoh\t2026-12-05\t2026-12-05\t2\tPoli Umum\tdr. Andi\tJ06.9\t195000\t185000\tSUBMITTED",
            "SEP-DIFF-PAT\t0002000000001\tRMDIFF\tPasien Berbeda\tRS_CONTOH\tRS Contoh\t2026-12-01\t2026-12-01\t2\tPoli Umum\tdr. Andi\tJ06.9\t195000\t180000\tSUBMITTED",
        ];
        $content2 = $header.implode("\n", $rows2)."\n";
        $file2 = UploadedFile::fake()->createWithContent('batch_frag_2.txt', $content2);

        $response = $this->actingAs($casemix)->post('/upload-txt', [
            'txt_files' => [$file1, $file2],
            'process_mode' => 'sync',
            'redirect_to' => 'fragmentation',
        ]);

        $response->assertRedirect(route('fragmentation.index'));
        $this->assertSame(2, CasemixImport::where('status', 'analyzed')->count());

        // Verifikasi Pasien A -> MERAH, selisih 4 hari
        $visitA2 = FragmentationVisit::where('no_sep', 'SEP-A2')->where('is_duplicate_sep', false)->firstOrFail();
        $this->assertSame('red', $visitA2->status_color);
        $this->assertSame(4, $visitA2->days_since_previous);
        $this->assertSame('INDIKASI FRAGMENTASI', $visitA2->episode->detection_label);

        // Verifikasi Duplikat SEP-A2 pada file kedua -> ditandai duplikat, bukan kunjungan fragmentasi ke-3
        $dupA2 = FragmentationVisit::where('no_sep', 'SEP-A2')->where('is_duplicate_sep', true)->firstOrFail();
        $this->assertSame('yellow', $dupA2->status_color);
        $this->assertSame('duplikat_sep', $dupA2->detection_category);

        // Verifikasi Pasien B -> HIJAU, selisih 11 hari
        $visitB2 = FragmentationVisit::where('no_sep', 'SEP-B2')->firstOrFail();
        $this->assertSame('green', $visitB2->status_color);
        $this->assertSame(11, $visitB2->days_since_previous);

        // Verifikasi Pasien C -> KUNING (PERLU ANALISIS MANUAL), beda diagnosis berjarak 3 hari
        $visitC2 = FragmentationVisit::where('no_sep', 'SEP-C2')->firstOrFail();
        $this->assertSame('yellow', $visitC2->status_color);
        $this->assertSame('perlu_analisis_manual_beda_dx', $visitC2->detection_category);
        $this->assertSame('PERLU ANALISIS MANUAL', $visitC2->episode->detection_label);

        // Verifikasi batas 1 hari, 3 hari, 7 hari -> MERAH; 8 hari -> HIJAU
        $this->assertSame('red', FragmentationVisit::where('no_sep', 'SEP-1D-2')->value('status_color'));
        $this->assertSame('indikasi_kuat_1_3', FragmentationVisit::where('no_sep', 'SEP-1D-2')->value('detection_category'));

        $this->assertSame('red', FragmentationVisit::where('no_sep', 'SEP-3D-2')->value('status_color'));
        $this->assertSame('indikasi_kuat_1_3', FragmentationVisit::where('no_sep', 'SEP-3D-2')->value('detection_category'));

        $visit7d = FragmentationVisit::where('no_sep', 'SEP-7D-2')->firstOrFail();
        $this->assertSame('red', $visit7d->status_color);
        $this->assertSame(7, $visit7d->days_since_previous);
        $this->assertSame('indikasi_kuat_4_7', $visit7d->detection_category);

        $visit8d = FragmentationVisit::where('no_sep', 'SEP-8D-2')->firstOrFail();
        $this->assertSame('green', $visit8d->status_color);
        $this->assertSame(8, $visit8d->days_since_previous);

        // Verifikasi Rumah Sakit berbeda -> HIJAU
        $this->assertSame('green', FragmentationVisit::where('no_sep', 'SEP-RS-1')->value('status_color'));
        $this->assertSame('green', FragmentationVisit::where('no_sep', 'SEP-RS-2')->value('status_color'));

        // Verifikasi Pasien berbeda -> HIJAU
        $this->assertSame('green', FragmentationVisit::where('no_sep', 'SEP-DIFF-PAT')->value('status_color'));

        // Verifikasi > 2 kunjungan (1 Des, 5 Des, 8 Des) tergabung dalam 1 episode berjumlah 3 kunjungan
        $visit3v3 = FragmentationVisit::where('no_sep', 'SEP-3V-3')->firstOrFail();
        $this->assertSame('red', $visit3v3->status_color);
        $this->assertSame(3, $visit3v3->days_since_previous);
        $this->assertSame(7, $visit3v3->days_from_first_in_chain);
        $this->assertSame(3, $visit3v3->episode->visit_count);

        // Verifikasi Data tidak lengkap -> KUNING tanpa kesimpulan otomatis
        $visitInc = FragmentationVisit::where('no_sep', 'SEP-INC-1')->firstOrFail();
        $this->assertSame('yellow', $visitInc->status_color);
        $this->assertSame('data_tidak_lengkap', $visitInc->detection_category);

        // Verifikasi Notifikasi otomatis muncul setelah upload
        $this->assertGreaterThan(0, FragmentationNotification::where('is_read', false)->count());

        // Verifikasi AI Analysis memiliki struktur TEMUAN SISTEM, ANALISIS RISIKO, REKOMENDASI berbasis bukti
        $epA = $visitA2->episode;
        $this->assertNotEmpty($epA->ai_analysis['temuan_sistem']);
        $this->assertNotEmpty($epA->ai_analysis['analisis_risiko']);
        $this->assertCount(6, $epA->ai_analysis['rekomendasi']);

        // Verifikasi Halaman Dashboard Fragmentasi, Filter, Detail Timeline, Tindak Lanjut, dan Export Excel/PDF
        $this->actingAs($casemix)->get('/klaim-fragmentasi')
            ->assertOk()
            ->assertSee('PERINGATAN KLAIM FRAGMENTASI!')
            ->assertSee('SEP-A2');

        $this->actingAs($casemix)->get('/klaim-fragmentasi?search=0001234567890&status_color=red')
            ->assertOk()
            ->assertSee('SEP-A2')
            ->assertDontSee('SEP-B2');

        $this->actingAs($casemix)->get(route('fragmentation.show', $epA))
            ->assertOk()
            ->assertSee('TEMUAN SISTEM:')
            ->assertSee('SEP-A1')
            ->assertSee('SEP-A2');

        // Uji Tindak Lanjut & Dokumen Pendukung
        $docFile = UploadedFile::fake()->createWithContent('resume_medis.pdf', '%PDF-1.4 dummy');
        $this->actingAs($casemix)->post(route('fragmentation.followup', $epA), [
            'verification_status' => 'perlu_klarifikasi',
            'officer_name' => 'Ns. Rina Verifikator',
            'verification_result' => 'Menunggu konfirmasi resume medis DPJP',
            'verifier_notes' => 'Perlu pengecekan indikasi kontrol ulang poli umum.',
            'supporting_document' => $docFile,
        ])->assertRedirect();

        $epA->refresh();
        $this->assertSame('perlu_klarifikasi', $epA->verification_status);
        $this->assertSame('Ns. Rina Verifikator', $epA->verifier_name);
        $this->assertCount(1, $epA->supporting_documents);
        $this->assertSame(1, FragmentationStatusLog::where('episode_id', $epA->id)->count());

        // Uji Export Excel & PDF
        $excelRes = $this->actingAs($casemix)->get(route('fragmentation.export.excel'));
        $excelRes->assertOk();

        $pdfRes = $this->actingAs($casemix)->get(route('fragmentation.export.pdf'));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // Uji upload TXT baru menggantikan seluruh data TXT sebelumnya
        $newTxt = $header
            ."SEP-NEW-1\t0007778889991\tRMNEW1\tPasien Baru\tRS_CONTOH\tRS Contoh\t2026-12-10\t2026-12-10\t2\tPoli Umum\tdr. Andi\tJ06.9\t195000\t180000\tSUBMITTED\n"
            ."SEP-NEW-2\t0007778889991\tRMNEW1\tPasien Baru\tRS_CONTOH\tRS Contoh\t2026-12-12\t2026-12-12\t2\tPoli Umum\tdr. Andi\tJ06.9\t195000\t180000\tSUBMITTED\n";
        $newFile = UploadedFile::fake()->createWithContent('txt_pengganti.txt', $newTxt);

        $this->actingAs($casemix)->post('/upload-txt', [
            'txt_file' => $newFile,
            'process_mode' => 'sync',
            'redirect_to' => 'fragmentation',
        ])->assertRedirect(route('fragmentation.index'));

        $this->assertSame(1, CasemixImport::count());
        $this->assertSame(0, FragmentationVisit::where('no_sep', 'SEP-A2')->count());
        $this->assertSame(2, FragmentationVisit::count());
        $this->assertSame('red', FragmentationVisit::where('no_sep', 'SEP-NEW-2')->value('status_color'));
    }
}
