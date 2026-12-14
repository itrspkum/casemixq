<?php

namespace App\Exports;

use App\Models\CasemixClaim;
use App\Models\ClaimActionPlan;
use App\Models\ClaimOptimizationStrategy;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class CasemixReportExport implements WithMultipleSheets
{
    protected ?int $importId;

    public function __construct(?int $importId = null)
    {
        $this->importId = $importId;
    }

    public function sheets(): array
    {
        return [
            new ClaimsAnalysisSheet($this->importId),
            new PendingRiskSheet($this->importId),
            new RevenueOptimizationSheet($this->importId),
            new StrategyAndActionSheet($this->importId),
        ];
    }
}

class ClaimsAnalysisSheet implements FromCollection, WithHeadings, WithTitle
{
    protected ?int $importId;

    public function __construct(?int $importId = null)
    {
        $this->importId = $importId;
    }

    public function title(): string
    {
        return 'Analisis Klaim SEP';
    }

    public function headings(): array
    {
        return [
            'No. SEP',
            'Jenis Pelayanan',
            'Kelas Rawat',
            'Poli / Unit',
            'DPJP',
            'LOS (Hari)',
            'Diagnosis Utama',
            'Diagnosis Sekunder',
            'Prosedur ICD-9-CM',
            'Kode INA-CBG',
            'Severity',
            'Tarif INA-CBG (Rp)',
            'Tarif RS (Rp)',
            'Nilai Klaim (Rp)',
            'Status Klaim',
            'Jumlah Temuan AI',
        ];
    }

    public function collection(): Collection
    {
        return CasemixClaim::withCount('recommendations')
            ->when($this->importId, fn ($q) => $q->where('import_id', $this->importId))
            ->get()
            ->map(fn (CasemixClaim $c) => [
                $c->no_sep,
                $c->jenis_pelayanan,
                $c->kelas_rawat,
                $c->poli_name,
                $c->dpjp_name,
                $c->los_days,
                $c->primary_icd10,
                implode('; ', $c->secondary_icd10_list ?? []),
                implode('; ', $c->icd9cm_list ?? []),
                $c->inacbg_code,
                $c->severity_level,
                (float) $c->tarif_inacbg,
                (float) $c->tarif_rs,
                (float) $c->claim_value,
                $c->claim_status,
                $c->recommendations_count,
            ]);
    }
}

class PendingRiskSheet implements FromCollection, WithHeadings, WithTitle
{
    protected ?int $importId;

    public function __construct(?int $importId = null)
    {
        $this->importId = $importId;
    }

    public function title(): string
    {
        return 'Prediksi Risiko Pending';
    }

    public function headings(): array
    {
        return [
            'No. SEP',
            'Skor Risiko (0-100)',
            'Kategori Risiko',
            'Pending Aktual?',
            'Status Verifikasi',
            'Penyebab Utama',
            'Dokumen Perlu Diperiksa',
            'Rekomendasi Pencegahan',
            'Prioritas',
        ];
    }

    public function collection(): Collection
    {
        return CasemixClaim::with('riskAssessment')
            ->when($this->importId, fn ($q) => $q->where('import_id', $this->importId))
            ->get()
            ->map(fn (CasemixClaim $c) => [
                $c->no_sep,
                optional($c->riskAssessment)->pending_risk_score ?? 0,
                optional($c->riskAssessment)->risk_category ?? 'RENDAH',
                optional($c->riskAssessment)->is_actual_pending ? 'YA (Pending Aktual)' : 'TIDAK (Prediksi AI)',
                optional($c->riskAssessment)->verification_label ?? 'PERLU VERIFIKASI REKAM MEDIS',
                implode(' | ', optional($c->riskAssessment)->risk_factors ?? []),
                implode(', ', optional($c->riskAssessment)->required_documents ?? []),
                optional($c->riskAssessment)->prevention_recommendation ?? '-',
                optional($c->riskAssessment)->priority ?? 'SEDANG',
            ]);
    }
}

class RevenueOptimizationSheet implements FromCollection, WithHeadings, WithTitle
{
    protected ?int $importId;

    public function __construct(?int $importId = null)
    {
        $this->importId = $importId;
    }

    public function title(): string
    {
        return 'Optimalisasi Pendapatan';
    }

    public function headings(): array
    {
        return [
            'No. SEP',
            'Nilai Klaim Saat Ini',
            'Nilai Disetujui',
            'Pending Aktual',
            'Potensi Kehilangan',
            'Skenario Konservatif',
            'Skenario Moderat',
            'Potensi Setelah Verifikasi',
            'Jenis Review Direkomendasikan',
            'Dasar Perhitungan',
        ];
    }

    public function collection(): Collection
    {
        return CasemixClaim::with('financialAnalysis')
            ->when($this->importId, fn ($q) => $q->where('import_id', $this->importId))
            ->get()
            ->map(fn (CasemixClaim $c) => [
                $c->no_sep,
                (float) (optional($c->financialAnalysis)->current_claim_value ?? 0),
                (float) (optional($c->financialAnalysis)->approved_value ?? 0),
                (float) (optional($c->financialAnalysis)->actual_pending_value ?? 0),
                (float) (optional($c->financialAnalysis)->potential_revenue_loss ?? 0),
                (float) (optional($c->financialAnalysis)->conservative_optimization ?? 0),
                (float) (optional($c->financialAnalysis)->moderate_optimization ?? 0),
                (float) (optional($c->financialAnalysis)->potential_after_verification ?? 0),
                optional($c->financialAnalysis)->recommended_review_type ?? '-',
                optional($c->financialAnalysis)->basis_notes ?? '-',
            ]);
    }
}

class StrategyAndActionSheet implements FromCollection, WithHeadings, WithTitle
{
    protected ?int $importId;

    public function __construct(?int $importId = null)
    {
        $this->importId = $importId;
    }

    public function title(): string
    {
        return 'Strategi & Action Plan';
    }

    public function headings(): array
    {
        return [
            'Dimensi / Jenis',
            'Judul',
            'Temuan',
            'Rekomendasi',
            'Unit / PIC',
            'Prioritas',
            'Target (Hari)',
            'Estimasi Dampak Finansial',
        ];
    }

    public function collection(): Collection
    {
        $rows = collect();

        ClaimOptimizationStrategy::when($this->importId, fn ($q) => $q->where('import_id', $this->importId))
            ->get()
            ->each(function ($s) use ($rows) {
                $rows->push([
                    $s->strategy_dimension,
                    $s->title,
                    $s->finding,
                    $s->recommendation,
                    $s->responsible_unit,
                    $s->priority,
                    $s->target_days,
                    (float) $s->estimated_financial_impact,
                ]);
            });

        ClaimActionPlan::when($this->importId, fn ($q) => $q->where('import_id', $this->importId))
            ->get()
            ->each(function ($p) use ($rows) {
                $rows->push([
                    'ACTION_PLAN ('.$p->status.')',
                    $p->title,
                    $p->finding,
                    $p->recommendation,
                    $p->pic,
                    $p->priority,
                    $p->target_days,
                    0,
                ]);
            });

        return $rows;
    }
}
