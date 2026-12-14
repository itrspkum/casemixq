<?php

namespace App\Exports;

use App\Services\Casemix\ExecutiveAnalyticsService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class ExecutiveAnalyticsExport implements WithMultipleSheets
{
    protected ExecutiveAnalyticsService $service;
    protected array $filters;

    public function __construct(ExecutiveAnalyticsService $service, array $filters = [])
    {
        $this->service = $service;
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        $claims = $this->service->getFilteredClaims($this->filters);
        $oppRisk = $this->service->getOpportunitiesAndRisks($claims);
        $finOcc = $this->service->getFinancialPerformanceAndOccupancy($claims);
        $los = $this->service->getLosPatterns($claims);
        $dxProc = $this->service->getDiagnosisAndProcedurePatterns($claims);

        return [
            new ExecutiveOppRiskSheet(collect($oppRisk['rec_buckets']), $oppRisk['summary']),
            new ExecutiveDpjpOccupancySheet(collect($finOcc['dpjp_performance']), collect($finOcc['occupancy_by_class'])),
            new ExecutiveLosPatternSheet(collect($los['los_buckets']), collect($los['by_severity'])),
            new ExecutiveDiagnosisProcedureSheet(collect($dxProc['top_diagnoses']), collect($dxProc['top_procedures'])),
        ];
    }
}

class ExecutiveOppRiskSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $recBuckets;
    protected array $summary;

    public function __construct(Collection $recBuckets, array $summary)
    {
        $this->recBuckets = $recBuckets;
        $this->summary = $summary;
    }

    public function title(): string
    {
        return 'Peluang & Risiko (Rp)';
    }

    public function headings(): array
    {
        return ['Kategori / Jenis Temuan', 'Jumlah Temuan / Klaim', 'Nilai Rupiah (Rp)'];
    }

    public function collection(): Collection
    {
        $rows = collect([
            ['Total Nilai INA-CBG', (int) $this->summary['total_claims'], (float) $this->summary['total_inacbg']],
            ['Total Tarif RS', (int) $this->summary['total_claims'], (float) $this->summary['total_rs']],
            ['Potensi Optimasi Konservatif', (int) $this->summary['total_claims'], (float) $this->summary['conservative_gain']],
            ['Potensi Optimasi Moderat', (int) $this->summary['total_claims'], (float) $this->summary['moderate_gain']],
            ['Potensi Optimasi Maksimal (Pasca Verifikasi)', (int) $this->summary['total_claims'], (float) $this->summary['potential_gain']],
            ['Klaim Pending Aktual', 0, (float) $this->summary['actual_pending_val']],
            ['Klaim Ditolak / Rejected', 0, (float) $this->summary['rejected_val']],
            ['Risiko Tinggi AI (Belum Pending)', 0, (float) $this->summary['high_risk_ai_val']],
            ['Risiko Fragmentasi RJ <= 7 Hari', 0, (float) $this->summary['fragmentation_val']],
            ['Risiko Purifikasi / Kelengkapan Berkas', 0, (float) $this->summary['purification_risk_val']],
            ['Defisit Selisih Tarif (Tarif RS > INA-CBG)', 0, (float) $this->summary['loss_deficit_val']],
        ]);

        foreach ($this->recBuckets as $b) {
            $rows->push([
                'Temuan: '.$b['label'],
                (int) $b['count'],
                (float) $b['impact'],
            ]);
        }

        return $rows;
    }
}

class ExecutiveDpjpOccupancySheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $dpjpPerformance;
    protected Collection $occupancyByClass;

    public function __construct(Collection $dpjpPerformance, Collection $occupancyByClass)
    {
        $this->dpjpPerformance = $dpjpPerformance;
        $this->occupancyByClass = $occupancyByClass;
    }

    public function title(): string
    {
        return 'Kinerja DPJP & Okupansi';
    }

    public function headings(): array
    {
        return ['Tipe Baris', 'DPJP / Kelas Rawat', 'Kunjungan', 'Hari Rawat (RI)', 'Rata LOS (Hari)', 'Total INA-CBG (Rp)', 'Total Tarif RS (Rp)', 'Margin (Rp)', 'CRR / Porsi (%)'];
    }

    public function collection(): Collection
    {
        $rows = collect();

        foreach ($this->dpjpPerformance as $r) {
            $rows->push([
                'DPJP',
                $r['dpjp'],
                (int) $r['visits'],
                (int) $r['inpatient_days'],
                (float) $r['avg_los'],
                (float) $r['total_inacbg'],
                (float) $r['total_rs'],
                (float) $r['margin'],
                (float) $r['crr'],
            ]);
        }

        foreach ($this->occupancyByClass as $c) {
            $rows->push([
                'Okupansi Kelas',
                $c['kelas'],
                (int) $c['visits'],
                (int) $c['inpatient_days'],
                (float) $c['avg_los'],
                (float) $c['total_inacbg'],
                (float) $c['total_rs'],
                (float) $c['total_inacbg'] - (float) $c['total_rs'],
                (float) $c['share_pct'],
            ]);
        }

        return $rows;
    }
}

class ExecutiveLosPatternSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $losBuckets;
    protected Collection $bySeverity;

    public function __construct(Collection $losBuckets, Collection $bySeverity)
    {
        $this->losBuckets = $losBuckets;
        $this->bySeverity = $bySeverity;
    }

    public function title(): string
    {
        return 'Pola LOS';
    }

    public function headings(): array
    {
        return ['Dimensi', 'Kategori / Severity', 'Jumlah Kasus', 'Rata LOS (Hari)', 'Total INA-CBG (Rp)', 'Total Tarif RS (Rp)', 'Margin (Rp)', 'CRR (%)'];
    }

    public function collection(): Collection
    {
        $rows = collect();

        foreach ($this->losBuckets as $b) {
            $rows->push([
                'Rentang LOS',
                $b['bucket'],
                (int) $b['count'],
                '-',
                (float) $b['total_inacbg'],
                (float) $b['total_rs'],
                (float) $b['margin'],
                (float) $b['crr'],
            ]);
        }

        foreach ($this->bySeverity as $s) {
            $crr = $s['total_rs'] > 0 ? round(($s['total_inacbg'] / $s['total_rs']) * 100, 1) : 0.0;
            $rows->push([
                'Keparahan (Severity)',
                $s['severity'],
                (int) $s['count'],
                (float) $s['avg_los'],
                (float) $s['total_inacbg'],
                (float) $s['total_rs'],
                (float) $s['margin'],
                $crr,
            ]);
        }

        return $rows;
    }
}

class ExecutiveDiagnosisProcedureSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $topDiagnoses;
    protected Collection $topProcedures;

    public function __construct(Collection $topDiagnoses, Collection $topProcedures)
    {
        $this->topDiagnoses = $topDiagnoses;
        $this->topProcedures = $topProcedures;
    }

    public function title(): string
    {
        return 'Pola Diagnosis & Prosedur';
    }

    public function headings(): array
    {
        return ['Tipe', 'Kode ICD-10 / ICD-9-CM', 'Deskripsi / Keterangan', 'Jumlah Kasus', 'Rata LOS (Hari)', 'Total INA-CBG (Rp)', 'Total Tarif RS (Rp)', 'Margin (Rp)'];
    }

    public function collection(): Collection
    {
        $rows = collect();

        foreach ($this->topDiagnoses as $d) {
            $rows->push([
                'Diagnosis Utama (ICD-10)',
                $d['code'],
                $d['desc'],
                (int) $d['count'],
                (float) $d['avg_los'],
                (float) $d['total_inacbg'],
                (float) $d['total_rs'],
                (float) $d['margin'],
            ]);
        }

        foreach ($this->topProcedures as $p) {
            $rows->push([
                'Prosedur (ICD-9-CM)',
                $p['code'],
                '-',
                (int) $p['count'],
                '-',
                (float) $p['total_inacbg'],
                (float) $p['total_rs'],
                (float) $p['total_inacbg'] - (float) $p['total_rs'],
            ]);
        }

        return $rows;
    }
}
