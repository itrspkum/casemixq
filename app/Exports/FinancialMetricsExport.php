<?php

namespace App\Exports;

use App\Services\Casemix\FinancialMetricsService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class FinancialMetricsExport implements WithMultipleSheets
{
    protected FinancialMetricsService $metricsService;
    protected array $filters;

    public function __construct(FinancialMetricsService $metricsService, array $filters = [])
    {
        $this->metricsService = $metricsService;
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        $enriched = $this->metricsService->getEnrichedClaims($this->filters);

        return [
            new DpjpTariffSheet($this->metricsService->getDpjpMetrics($enriched)),
            new InacbgCostSheet($this->metricsService->getInacbgCostMetrics($enriched)['all']),
            new BillingComponentsSheet($this->metricsService->getTopUpAndDeepMetrics($enriched)['component_totals']),
            new SandingAndTopUpSheet($enriched),
        ];
    }
}

class DpjpTariffSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $rows;

    public function __construct(Collection $rows)
    {
        $this->rows = $rows;
    }

    public function title(): string
    {
        return 'Tarif per DPJP';
    }

    public function headings(): array
    {
        return [
            'Dokter DPJP',
            'Klaim RI',
            'Klaim RJ',
            'Total Kunjungan (SEP)',
            'Pasien Unik',
            'Rata LOS (Hari)',
            'Total Tarif INA-CBG (Rp)',
            'Total Tarif RS (Rp)',
            'Rata Tarif INA-CBG (Rp)',
            'Selisih Klaim (Rp)',
            'Potensi Top Up Legal (Rp)',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn (array $r) => [
            $r['dpjp'],
            $r['ri_count'],
            $r['rj_count'],
            $r['visits'],
            $r['unique_patients'],
            $r['avg_los'],
            $r['total_inacbg'],
            $r['total_rs'],
            $r['avg_inacbg'],
            $r['selisih_klaim'],
            $r['potential_topup'],
        ]);
    }
}

class InacbgCostSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $rows;

    public function __construct(Collection $rows)
    {
        $this->rows = $rows;
    }

    public function title(): string
    {
        return 'Biaya per INA-CBG';
    }

    public function headings(): array
    {
        return [
            'Kode INA-CBG',
            'Deskripsi',
            'Jenis Layanan',
            'Jumlah Kunjungan',
            'Pasien Unik',
            'Rata LOS',
            'Total Tarif INA-CBG (Rp)',
            'Total Tarif RS (Rp)',
            'Selisih Klaim (Rp)',
            'Jumlah Outlier',
        ];
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn (array $r) => [
            $r['inacbg_code'],
            $r['inacbg_desc'],
            $r['jenis_pelayanan'],
            $r['visits'],
            $r['unique_patients'],
            $r['avg_los'],
            $r['total_inacbg'],
            $r['total_rs'],
            $r['selisih'],
            $r['outlier_count'],
        ]);
    }
}

class BillingComponentsSheet implements FromCollection, WithHeadings, WithTitle
{
    protected array $components;

    public function __construct(array $components)
    {
        $this->components = $components;
    }

    public function title(): string
    {
        return 'Komponen Biaya RS';
    }

    public function headings(): array
    {
        return ['Komponen Biaya', 'Total Nominal (Rp)'];
    }

    public function collection(): Collection
    {
        return collect($this->components)->map(fn (array $c) => [
            $c['label'],
            $c['amount'],
        ]);
    }
}

class SandingAndTopUpSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $enriched;

    public function __construct(Collection $enriched)
    {
        $this->enriched = $enriched;
    }

    public function title(): string
    {
        return 'Sanding & Top Up';
    }

    public function headings(): array
    {
        return [
            'No. SEP',
            'DPJP',
            'Layanan',
            'Kode INA-CBG',
            'Tarif Sebelum (Rp)',
            'Tarif RS (Rp)',
            'Selisih Awal (Rp)',
            'Top Up Special CMG Aktual (Rp)',
            'Potensi Top Up Legal (Rp)',
            'Tarif Sesudah Optimalisasi (Rp)',
            'Tarif iDRG (Rp)',
            'Outlier Biaya?',
            'Outlier LOS?',
            'Naik Kelas',
        ];
    }

    public function collection(): Collection
    {
        return $this->enriched->map(fn (array $i) => [
            $i['claim']->no_sep,
            $i['dpjp'],
            $i['jenis_pelayanan'],
            $i['inacbg_code'],
            $i['claim_value'],
            $i['tarif_rs'],
            $i['selisih_klaim'],
            $i['topup_actual_total'],
            $i['potential_topup_opt'],
            $i['after_opt_potential'],
            $i['idrg_tariff'] ?? 0,
            $i['is_cost_outlier'] ? 'YA' : 'TIDAK',
            $i['is_los_outlier'] ? 'YA' : 'TIDAK',
            $i['is_naik_kelas'] ? $i['naik_kelas_label'] : '-',
        ]);
    }
}
