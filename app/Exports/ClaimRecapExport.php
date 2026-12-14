<?php

namespace App\Exports;

use App\Services\Casemix\ClaimRecapService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class ClaimRecapExport implements WithMultipleSheets
{
    protected ClaimRecapService $service;
    protected array $filters;

    public function __construct(ClaimRecapService $service, array $filters = [])
    {
        $this->service = $service;
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        $summary = $this->service->getSummaryAndTrends($this->filters);
        $cmg = $this->service->getCmgPatientBreakdown($this->filters);
        $resources = $this->service->getResourceSubmissionsRecap($this->filters);

        return [
            new MonthlyTrendRecapSheet($summary['monthly_trend']),
            new CmgPatientRecapSheet($cmg['rows']),
            new ResourceSubmissionRecapSheet($resources['rows']),
        ];
    }
}

class MonthlyTrendRecapSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $rows;

    public function __construct(Collection $rows)
    {
        $this->rows = $rows;
    }

    public function title(): string
    {
        return 'Tren Multi-Bulan';
    }

    public function headings(): array
    {
        return ['Bulan (YYYY-MM)', 'Total SEP', 'Rawat Inap (RI)', 'Rawat Jalan (RJ)', 'Total INA-CBG (Rp)', 'Total Tarif RS (Rp)', 'Selisih (Rp)'];
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn ($r) => [
            $r->ym,
            (int) $r->visits,
            (int) $r->ri_visits,
            (int) $r->rj_visits,
            (float) $r->total_inacbg,
            (float) $r->total_rs,
            (float) $r->total_inacbg - (float) $r->total_rs,
        ]);
    }
}

class CmgPatientRecapSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $rows;

    public function __construct(Collection $rows)
    {
        $this->rows = $rows;
    }

    public function title(): string
    {
        return 'Pasien per Kasus CMG';
    }

    public function headings(): array
    {
        return ['Kode CMG', 'Kelompok CMG', 'Pasien Unik', 'Total Kunjungan (SEP)', 'RI', 'RJ', 'Rata LOS (Hari)', 'Total INA-CBG (Rp)', 'Total Tarif RS (Rp)', 'Selisih (Rp)'];
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn (array $r) => [
            $r['cmg_code'],
            $r['cmg_label'],
            $r['patients'],
            $r['visits'],
            $r['ri_count'],
            $r['rj_count'],
            $r['avg_los'],
            $r['total_inacbg'],
            $r['total_rs'],
            $r['selisih'],
        ]);
    }
}

class ResourceSubmissionRecapSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $rows;

    public function __construct(Collection $rows)
    {
        $this->rows = $rows;
    }

    public function title(): string
    {
        return 'Alkes Ambulans Darah Obat';
    }

    public function headings(): array
    {
        return ['No. SEP', 'Layanan', 'DPJP', 'Alkes & BMHP (Rp)', 'Ambulans / Rujukan (Rp)', 'Pelayanan Darah (Rp)', 'Kantong Darah', 'Obat-Obatan (Rp)', 'Total 4 Komponen (Rp)'];
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn (array $r) => [
            $r['claim']->no_sep,
            $r['claim']->jenis_pelayanan,
            $r['claim']->dpjp_name ?: '-',
            $r['alkes_amt'],
            $r['ambulance_amt'],
            $r['blood_amt'],
            $r['blood_bags'],
            $r['drug_amt'],
            $r['total_resource_amt'],
        ]);
    }
}
