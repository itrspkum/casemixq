<?php

namespace App\Exports;

use App\Services\Casemix\TariffCodingAuditService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class TariffCodingAuditExport implements WithMultipleSheets
{
    protected TariffCodingAuditService $auditService;
    protected array $filters;

    public function __construct(TariffCodingAuditService $auditService, array $filters = [])
    {
        $this->auditService = $auditService;
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        $enriched = $this->auditService->getEnrichedClaims($this->filters);
        $icd10 = $this->auditService->auditIcd10($enriched);
        $cross = $this->auditService->buildCrossCheckMatrix($enriched);

        return [
            new Icd10AuditSheet($icd10['cases']),
            new CrossCheckMatrixSheet($cross['matrix']),
            new CrossCheckMismatchSheet($cross['mismatches']),
        ];
    }
}

class Icd10AuditSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $cases;

    public function __construct(Collection $cases)
    {
        $this->cases = $cases;
    }

    public function title(): string
    {
        return 'Audit Koding ICD-10';
    }

    public function headings(): array
    {
        return ['No. SEP', 'DPJP', 'Layanan', 'ICD-10 Utama', 'ICD-10 Sekunder', 'Kategori Temuan', 'Rincian Audit'];
    }

    public function collection(): Collection
    {
        return $this->cases->map(function (array $row) {
            $types = collect($row['findings'])->pluck('type')->unique()->implode(', ');
            $msgs = collect($row['findings'])->pluck('msg')->implode(' | ');

            return [
                $row['claim']->no_sep,
                $row['claim']->dpjp_name ?: '-',
                $row['claim']->jenis_pelayanan ?: '-',
                $row['primary'],
                implode('; ', $row['secondary']),
                $types,
                $msgs,
            ];
        });
    }
}

class CrossCheckMatrixSheet implements FromCollection, WithHeadings, WithTitle
{
    protected array $matrix;

    public function __construct(array $matrix)
    {
        $this->matrix = $matrix;
    }

    public function title(): string
    {
        return 'Ringkasan CrossCheck';
    }

    public function headings(): array
    {
        return ['Kategori Komponen', 'Total Kasus Terkait', 'Sesuai', 'Biaya Ada / Kode Kosong', 'Kode Ada / Biaya Rp 0', 'Total Biaya Komponen (Rp)'];
    }

    public function collection(): Collection
    {
        return collect($this->matrix)->map(fn (array $m) => [
            $m['title'],
            $m['summary']['total_relevant'],
            $m['summary']['sesuai'],
            $m['summary']['undercoding_tindakan'],
            $m['summary']['billing_nol'],
            $m['summary']['total_component_amount'],
        ]);
    }
}

class CrossCheckMismatchSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $mismatches;

    public function __construct(Collection $mismatches)
    {
        $this->mismatches = $mismatches;
    }

    public function title(): string
    {
        return 'Ketidaksesuaian Tarif-Kode';
    }

    public function headings(): array
    {
        return ['No. SEP', 'Kategori', 'DPJP', 'Status', 'Biaya Komponen RS (Rp)', 'Kode Tindakan ICD-9-CM', 'Catatan Audit'];
    }

    public function collection(): Collection
    {
        return $this->mismatches->map(fn (array $m) => [
            $m['claim']->no_sep,
            $m['category_title'],
            $m['claim']->dpjp_name ?: '-',
            $m['status_label'],
            $m['billing_amount'],
            implode('; ', $m['matched_procs']),
            $m['note'],
        ]);
    }
}
