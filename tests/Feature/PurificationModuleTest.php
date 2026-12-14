<?php

namespace Tests\Feature;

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

class PurificationModuleTest extends TestCase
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

    public function test_purification_detects_duplicates_incomplete_and_holiday_seps(): void
    {
        Storage::fake('local');
        $casemix = User::where('email', 'casemix@casemix.rs')->firstOrFail();

        $header = "NO_SEP\tNO_KARTU\tNO_RM\tNAMA_PASIEN\tKODE_RS\tNAMA_RS\tTGL_PELAYANAN\tTGL_SEP\tJNS_PELAYANAN\tPOLI\tDPJP\tDIAG_UTAMA\tKODE_INACBG\tTARIF_INACBG\tTARIF_RS\tSTATUS_KLAIM\n";

        $rows = [
            // 1. Berkas bersih (Selasa 2026-12-08)
            "SEP-CLEAN-1\t0001110001111\tRM01\tPasien Bersih\tRS1\tRS Contoh\t2026-12-08\t2026-12-08\t2\tPoli Dalam\tdr. Budi, Sp.PD\tE11.9\tQ-5-44-0\t195000\t175000\tSUBMITTED",

            // 2. Duplikasi No SEP (SEP-DUP-1 muncul 2 kali)
            "SEP-DUP-1\t0001110002222\tRM02\tPasien Duplikat\tRS1\tRS Contoh\t2026-12-08\t2026-12-08\t2\tPoli Umum\tdr. Andi\tJ06.9\tQ-5-44-0\t195000\t180000\tSUBMITTED",
            "SEP-DUP-1\t0001110002222\tRM02\tPasien Duplikat\tRS1\tRS Contoh\t2026-12-08\t2026-12-08\t2\tPoli Umum\tdr. Andi\tJ06.9\tQ-5-44-0\t195000\t180000\tSUBMITTED",

            // 3. Tidak lengkap (tanpa No Kartu, tanpa Diagnosis Utama, tanpa INA-CBG)
            "SEP-INC-1\t\tRM03\tPasien Kurang\tRS1\tRS Contoh\t2026-12-08\t2026-12-08\t2\tPoli Umum\tdr. Andi\t\t\t0\t0\tSUBMITTED",

            // 4. SEP terbit di Hari Libur Nasional (2026-12-25 Natal)
            "SEP-NATAL-1\t0001110004444\tRM04\tPasien Natal\tRS1\tRS Contoh\t2026-12-25\t2026-12-25\t2\tPoli Saraf\tdr. Sari, Sp.S\tG43.9\tQ-5-44-0\t195000\t180000\tSUBMITTED",

            // 5. SEP terbit di Hari Minggu (2026-12-06)
            "SEP-MINGGU-1\t0001110005555\tRM05\tPasien Minggu\tRS1\tRS Contoh\t2026-12-06\t2026-12-06\t2\tPoli Mata\tdr. Citra, Sp.M\tH25.9\tQ-5-44-0\t195000\t180000\tSUBMITTED",

            // 6. SEP hari Sabtu (2026-12-12) - awalnya bersih, nanti diuji toggle Sabtu
            "SEP-SABTU-1\t0001110006666\tRM06\tPasien Sabtu\tRS1\tRS Contoh\t2026-12-12\t2026-12-12\t2\tPoli Anak\tdr. Rina, Sp.A\tJ00\tQ-5-44-0\t195000\t180000\tSUBMITTED",
        ];

        $file = UploadedFile::fake()->createWithContent('purifikasi_test.txt', $header.implode("\n", $rows)."\n");

        $this->actingAs($casemix)->post('/upload-txt', [
            'txt_file' => $file,
            'process_mode' => 'sync',
        ])->assertRedirect();

        // Cek berkas bersih
        $clean = ClaimPurification::where('no_sep', 'SEP-CLEAN-1')->firstOrFail();
        $this->assertSame('BERSIH', $clean->purification_status);
        $this->assertSame(100, $clean->cleanliness_score);
        $this->assertFalse($clean->is_duplicate);
        $this->assertFalse($clean->is_incomplete);
        $this->assertFalse($clean->is_holiday_sep);

        // Cek duplikasi
        $dups = ClaimPurification::where('no_sep', 'SEP-DUP-1')->get();
        $this->assertCount(2, $dups);
        $this->assertTrue($dups->every(fn ($p) => $p->is_duplicate && $p->purification_status === 'TIDAK_LAYAK_AJU'));

        // Cek ketidaklengkapan
        $inc = ClaimPurification::where('no_sep', 'SEP-INC-1')->firstOrFail();
        $this->assertTrue($inc->is_incomplete);
        $this->assertNotEmpty($inc->missing_items);

        // Cek SEP Hari Libur Nasional & Minggu
        $natal = ClaimPurification::where('no_sep', 'SEP-NATAL-1')->firstOrFail();
        $this->assertTrue($natal->is_holiday_sep);
        $this->assertSame('hari_libur_nasional', $natal->holiday_type);
        $this->assertStringContainsString('Natal', (string) $natal->holiday_name);

        $minggu = ClaimPurification::where('no_sep', 'SEP-MINGGU-1')->firstOrFail();
        $this->assertTrue($minggu->is_holiday_sep);
        $this->assertSame('minggu', $minggu->holiday_type);

        // Awalnya Sabtu belum dianggap hari libur
        $sabtu = ClaimPurification::where('no_sep', 'SEP-SABTU-1')->firstOrFail();
        $this->assertFalse($sabtu->is_holiday_sep);

        // Halaman Purifikasi Klaim & SEP Hari Libur render 200 OK
        $this->actingAs($casemix)->get(route('purification.index'))
            ->assertOk()
            ->assertSee('Purifikasi Kebersihan Berkas Sebelum Pengajuan')
            ->assertSee('SEP-DUP-1')
            ->assertSee('SEP-NATAL-1');

        $this->actingAs($casemix)->get(route('purification.holidays'))
            ->assertOk()
            ->assertSee('SEP-NATAL-1')
            ->assertSee('SEP-MINGGU-1')
            ->assertDontSee('SEP-CLEAN-1');

        // Aktifkan Hari Sabtu sebagai hari libur poli -> SEP-SABTU-1 otomatis terdeteksi libur
        $this->actingAs($casemix)->post(route('purification.holidays.saturday'), [
            'saturday_holiday' => '1',
        ])->assertRedirect();

        $this->assertTrue($sabtu->fresh()->is_holiday_sep);
        $this->assertSame('sabtu', $sabtu->fresh()->holiday_type);

        // Tambahkan hari libur kustom RS pada 2026-12-08 -> SEP-CLEAN-1 terdeteksi libur khusus RS
        $this->actingAs($casemix)->post(route('purification.holidays.store'), [
            'holiday_date' => '2026-12-08',
            'name' => 'HUT Rumah Sakit',
            'category' => 'khusus_rs',
        ])->assertRedirect();

        $this->assertTrue($clean->fresh()->is_holiday_sep);
        $this->assertSame('hari_libur_khusus_rs', $clean->fresh()->holiday_type);

        // Update tindak lanjut purifikasi
        $this->actingAs($casemix)->patch(route('purification.followup', $natal), [
            'followup_status' => 'siap_diajukan',
            'verifier_notes' => 'Bukti triase IGD terlampir.',
        ])->assertRedirect();

        $this->assertSame('siap_diajukan', $natal->fresh()->followup_status);

        // Export Excel Purifikasi
        $this->actingAs($casemix)->get(route('purification.export.excel'))->assertOk();
    }
}
