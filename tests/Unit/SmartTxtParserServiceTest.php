<?php

namespace Tests\Unit;

use App\Services\Casemix\SmartTxtParserService;
use Database\Seeders\ParserProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartTxtParserServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ParserProfileSeeder::class);
    }

    public function test_it_detects_and_parses_eklaim_tab_delimited_txt(): void
    {
        $txt = "# E-KLAIM v5.8 Export\n"
            . "NO_SEP\tNO_KARTU\tNAMA_PASIEN\tTGL_MASUK\tTGL_KELUAR\tJNS_PELAYANAN\tKLS_RAWAT\tPOLI\tDPJP\tDIAG_UTAMA\tDIAG_SEKUNDER\tPROSEDUR\tKODE_INACBG\tDESKRIPSI_INACBG\tSEVERITY\tTARIF_INACBG\tTARIF_RS\tSTATUS_KLAIM\n"
            . "0123R0011226V000001\t0001234567890\tTn. Ahmad\t2026-11-01\t2026-11-05\t1\t3\tPenyakit Dalam\tdr. Budi, Sp.PD\tJ18.9\tE87.6;D64.9\t87.44\tJ-4-16-I\tPneumonia Ringan\t1\t3850000\t4600000\tSUBMITTED\n";

        $parser = new SmartTxtParserService();
        $inspection = $parser->inspect($txt);

        $this->assertTrue($inspection['valid']);
        $this->assertFalse($inspection['mapping_required']);
        $this->assertSame("\t", $inspection['delimiter']);
        $this->assertSame('5.8', $inspection['detected_version']);
        $this->assertSame('eklaim_v5_tab', $inspection['matched_profile']->code);

        $result = $parser->parse($txt, $inspection['matched_profile']);
        $this->assertCount(1, $result['records']);
        $this->assertEmpty($result['errors']);

        $row = $result['records'][0];
        $this->assertSame('0123R0011226V000001', $row['no_sep']);
        $this->assertSame('RI', $row['jenis_pelayanan']);
        $this->assertSame(5, $row['los_days']);
        $this->assertSame('J18.9', $row['primary_icd10']);
        $this->assertSame(['E87.6', 'D64.9'], $row['secondary_icd10_list']);
        $this->assertSame(['87.44'], $row['icd9cm_list']);
        $this->assertSame(3850000.0, $row['tarif_inacbg']);
        $this->assertSame(4600000.0, $row['tarif_rs']);
    }

    public function test_it_detects_and_parses_pipe_delimited_simrs_txt(): void
    {
        $txt = "NO_SEP|NOKARTU|TGL_MASUK|TGL_PULANG|JENIS_RAWAT|KELAS_RAWAT|POLI|DPJP|DIAG_UTAMA|DIAGLIST|PROCLIST|INACBG|SEVERITY|TARIF_INACBG|TARIF_RS|STATUS\n"
            . "0123R0011226V000002|0009998887776|02-11-2026|06-11-2026|RI|2|Saraf|dr. Sari, Sp.S|I63.9|I10#E11.6|87.03|I-4-10-II|2|8544000|8100000|PENDING\n";

        $parser = new SmartTxtParserService();
        $inspection = $parser->inspect($txt);

        $this->assertTrue($inspection['valid']);
        $this->assertFalse($inspection['mapping_required']);
        $this->assertSame('|', $inspection['delimiter']);
        $this->assertSame('eklaim_pipe_simrs', $inspection['matched_profile']->code);

        $result = $parser->parse($txt, $inspection['matched_profile']);
        $this->assertCount(1, $result['records']);
        $row = $result['records'][0];
        $this->assertSame('pending_actual', $row['claim_status']);
        $this->assertSame(['I10', 'E11.6'], $row['secondary_icd10_list']);
        $this->assertSame(2, $row['severity_level']);
    }

    public function test_it_requires_mapping_when_format_is_unrecognized(): void
    {
        $txt = "KOL_A;KOL_B;KOL_C\nVAL1;VAL2;VAL3\n";

        $parser = new SmartTxtParserService();
        $inspection = $parser->inspect($txt);

        $this->assertTrue($inspection['valid']);
        $this->assertTrue($inspection['mapping_required']);
        $this->assertNull($inspection['matched_profile']);
    }

    public function test_it_extracts_primary_and_secondary_from_combined_diaglist_column(): void
    {
        $txt = "KODE_RS\tADMISSION_DATE\tDISCHARGE_DATE\tPTD\tDIAGLIST\tPROCLIST\tINACBG\tTARIF_INACBG\tTARIF_RS\tMRN\tDPJP\tSEP\tNOKARTU\n"
            . "3317038\t2026-09-28\t2026-09-30\t1\tJ18.0;E87.6\t\tJ-4-16-I\t3613600\t2289581\t001362\tdr. Erlisa\t0157R0050926V001261\t0001234567644\n";

        $parser = new SmartTxtParserService();
        $inspection = $parser->inspect($txt);
        $result = $parser->parse($txt, $inspection['matched_profile']);

        $this->assertCount(1, $result['records']);
        $this->assertSame('J18.0', $result['records'][0]['primary_icd10']);
        $this->assertSame(['E87.6'], $result['records'][0]['secondary_icd10_list']);
    }
}
