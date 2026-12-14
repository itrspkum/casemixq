<?php

namespace App\Exports;

use App\Services\Casemix\VisitLosAnalysisService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class VisitLosAnalysisExport implements WithMultipleSheets
{
    protected VisitLosAnalysisService $service;
    protected array $filters;

    public function __construct(VisitLosAnalysisService $service, array $filters = [])
    {
        $this->service = $service;
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        $claims = $this->service->getFilteredClaims($this->filters);
        $radar = $this->service->analyzeRadarAndVisitPatterns($claims);
        $sev3 = $this->service->analyzeSeverity3AndHighLos($claims);
        $mildLow = $this->service->analyzeMildAndLowLos($claims);
        $oneDay = $this->service->analyzeOneDayAndTherapySessions($claims);

        return [
            new RadarRiskSheet($radar['radar_rows']),
            new ReadmissionAndControlSheet($radar['readmissions'], $radar['post_inpatient_controls']),
            new SeverityLosAnomalySheet($sev3['rows'], $mildLow['low_los_severe'], $mildLow['mild_long_los']),
            new OneDayAndTherapySheet($oneDay['one_day_inpatient'], $oneDay['therapy_rows']),
        ];
    }
}

class RadarRiskSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $rows;

    public function __construct(Collection $rows)
    {
        $this->rows = $rows;
    }

    public function title(): string
    {
        return 'Radar Berkas Berisiko';
    }

    public function headings(): array
    {
        return ['No. SEP', 'Layanan', 'DPJP', 'ICD-10', 'LOS (Hari)', 'Severity', 'Skor Radar', 'Sinyal Risiko'];
    }

    public function collection(): Collection
    {
        return $this->rows->map(fn (array $r) => [
            $r['claim']->no_sep,
            $r['claim']->jenis_pelayanan,
            $r['claim']->dpjp_name ?: '-',
            $r['claim']->primary_icd10 ?: '-',
            $r['claim']->los_days,
            $r['claim']->severity_level,
            $r['radar_score'],
            implode(' | ', $r['signals']),
        ]);
    }
}

class ReadmissionAndControlSheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $readmissions;
    protected Collection $postControls;

    public function __construct(Collection $readmissions, Collection $postControls)
    {
        $this->readmissions = $readmissions;
        $this->postControls = $postControls;
    }

    public function title(): string
    {
        return 'Readmisi & Kontrol Pasca RI';
    }

    public function headings(): array
    {
        return ['Kategori', 'No. SEP Saat Ini', 'SEP Sebelumnya', 'Selisih Hari', 'ICD-10 Utama', 'DPJP'];
    }

    public function collection(): Collection
    {
        $r1 = $this->readmissions->map(fn (array $r) => [
            'Readmisi RI (<= 30 hr)',
            $r['claim']->no_sep,
            $r['prev_claim']->no_sep,
            $r['gap_days'],
            $r['claim']->primary_icd10 ?: '-',
            $r['claim']->dpjp_name ?: '-',
        ]);

        $r2 = $this->postControls->map(fn (array $r) => [
            'Kontrol Pasca Rawat Inap',
            $r['claim']->no_sep,
            $r['ri_claim']->no_sep,
            $r['gap_days'],
            $r['claim']->primary_icd10 ?: '-',
            $r['claim']->dpjp_name ?: '-',
        ]);

        return $r1->concat($r2);
    }
}

class SeverityLosAnomalySheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $sev3Rows;
    protected Collection $lowLosSevere;
    protected Collection $mildLongLos;

    public function __construct(
        Collection $sev3Rows,
        Collection $lowLosSevere,
        Collection $mildLongLos
    )
    {
        $this->sev3Rows = $sev3Rows;
        $this->lowLosSevere = $lowLosSevere;
        $this->mildLongLos = $mildLongLos;
    }

    public function title(): string
    {
        return 'Anomali Severity & LOS';
    }

    public function headings(): array
    {
        return ['Kelompok', 'No. SEP', 'DPJP', 'Severity', 'LOS (Hari)', 'Tarif INA-CBG (Rp)', 'Tarif RS (Rp)', 'Keterangan'];
    }

    public function collection(): Collection
    {
        $a = $this->sev3Rows->map(fn (array $r) => [
            implode(', ', $r['tags']),
            $r['claim']->no_sep,
            $r['claim']->dpjp_name ?: '-',
            $r['claim']->severity_level,
            $r['claim']->los_days,
            (float) $r['claim']->tarif_inacbg,
            (float) $r['claim']->tarif_rs,
            'Keparahan Berat / LOS Tinggi',
        ]);

        $b = $this->lowLosSevere->map(fn (array $r) => [
            'LOS Rendah + Keparahan Berat',
            $r['claim']->no_sep,
            $r['claim']->dpjp_name ?: '-',
            $r['claim']->severity_level,
            $r['claim']->los_days,
            (float) $r['claim']->tarif_inacbg,
            (float) $r['claim']->tarif_rs,
            $r['issue'],
        ]);

        $c = $this->mildLongLos->map(fn (array $r) => [
            'Keparahan Ringan + LOS Panjang',
            $r['claim']->no_sep,
            $r['claim']->dpjp_name ?: '-',
            $r['claim']->severity_level,
            $r['claim']->los_days,
            (float) $r['claim']->tarif_inacbg,
            (float) $r['claim']->tarif_rs,
            $r['issue'],
        ]);

        return $a->concat($b)->concat($c);
    }
}

class OneDayAndTherapySheet implements FromCollection, WithHeadings, WithTitle
{
    protected Collection $oneDay;
    protected Collection $therapy;

    public function __construct(Collection $oneDay, Collection $therapy)
    {
        $this->oneDay = $oneDay;
        $this->therapy = $therapy;
    }

    public function title(): string
    {
        return 'Ranap 1 Hari & Sesi Terapi';
    }

    public function headings(): array
    {
        return ['Kategori', 'No. SEP', 'DPJP', 'ICD-10', 'Prosedur', 'LOS', 'Status / Catatan'];
    }

    public function collection(): Collection
    {
        $a = $this->oneDay->map(fn (array $r) => [
            'Rawat Inap 1 Hari',
            $r['claim']->no_sep,
            $r['claim']->dpjp_name ?: '-',
            $r['claim']->primary_icd10 ?: '-',
            implode('; ', $r['claim']->icd9cm_list ?? []),
            $r['claim']->los_days,
            $r['status'].' — '.$r['note'],
        ]);

        $b = $this->therapy->map(fn (array $r) => [
            'Sesi Terapi: '.$r['therapy_type'],
            $r['claim']->no_sep,
            $r['claim']->dpjp_name ?: '-',
            $r['claim']->primary_icd10 ?: '-',
            implode('; ', $r['claim']->icd9cm_list ?? []),
            $r['claim']->los_days,
            $r['claim']->jenis_pelayanan,
        ]);

        return $a->concat($b);
    }
}
