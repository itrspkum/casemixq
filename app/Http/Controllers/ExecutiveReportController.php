<?php

namespace App\Http\Controllers;

use App\Exports\CasemixReportExport;
use App\Models\CasemixClaim;
use App\Models\CasemixImport;
use App\Models\ClaimActionPlan;
use App\Models\ClaimOptimizationStrategy;
use App\Models\ClaimRecommendation;
use App\Models\SystemSetting;
use App\Services\Casemix\AuditTrailService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExecutiveReportController extends Controller
{
    public function index(): View
    {
        $activeImports = CasemixImport::where('status', 'analyzed')->orderBy('id')->get();
        $selectedImport = $activeImports->last();
        $activeFilenames = $activeImports->pluck('original_filename')->filter()->implode(', ');
        $reportData = $this->compileReportData($selectedImport);

        return view('reports.index', compact('selectedImport', 'activeImports', 'activeFilenames', 'reportData'));
    }

    public function exportPdf(Request $request, AuditTrailService $audit): Response
    {
        $selectedImport = CasemixImport::where('status', 'analyzed')->latest()->first();

        $reportData = $this->compileReportData($selectedImport);

        $audit->log(
            action: 'report_pdf_generated',
            entityType: 'CasemixImport',
            entityId: $selectedImport?->id,
            description: 'Laporan Eksekutif 12 Halaman PDF diunduh untuk '.($selectedImport?->original_filename ?? 'Data Aktif'),
            request: $request,
        );

        $pdf = Pdf::loadView('reports.pdf-12pages', compact('selectedImport', 'reportData'))
            ->setPaper('a4', 'portrait');

        $filename = 'AI_Casemix_Executive_Report_'.now()->format('Ymd').'.pdf';

        return $pdf->download($filename);
    }

    public function exportExcel(Request $request, AuditTrailService $audit): BinaryFileResponse
    {
        $selectedImport = CasemixImport::where('status', 'analyzed')->latest()->first();

        $audit->log(
            action: 'report_excel_generated',
            entityType: 'CasemixImport',
            entityId: $selectedImport?->id,
            description: 'Laporan Excel Casemix diunduh untuk '.($selectedImport?->original_filename ?? 'Data Aktif'),
            request: $request,
        );

        $filename = 'AI_Casemix_Report_'.now()->format('Ymd').'.xlsx';

        return Excel::download(new CasemixReportExport(), $filename);
    }

    protected function compileReportData(?CasemixImport $import): array
    {
        $hospitalName = (string) SystemSetting::getValue('hospital_name', 'RSUD Harapan Nusantara');
        $hospitalCode = (string) SystemSetting::getValue('hospital_code', '3171001');
        $hospitalClass = (string) SystemSetting::getValue('hospital_class', 'C');

        $claims = CasemixClaim::with(['riskAssessment', 'financialAnalysis', 'grouping', 'recommendations'])->get();

        $totalClaims = $claims->count();
        $totalClaimValue = (float) $claims->sum('claim_value');
        $totalTarifInacbg = (float) $claims->sum('tarif_inacbg');
        $totalTarifRs = (float) $claims->sum('tarif_rs');
        $approvedClaims = $claims->where('claim_status', 'approved');
        $pendingActualClaims = $claims->where('claim_status', 'pending_actual');
        $rejectedClaims = $claims->where('claim_status', 'rejected');

        $riskBreakdown = [
            'RENDAH' => $claims->filter(fn ($c) => $c->riskAssessment?->risk_category === 'RENDAH')->count(),
            'SEDANG' => $claims->filter(fn ($c) => $c->riskAssessment?->risk_category === 'SEDANG')->count(),
            'TINGGI' => $claims->filter(fn ($c) => $c->riskAssessment?->risk_category === 'TINGGI')->count(),
            'SANGAT_TINGGI' => $claims->filter(fn ($c) => $c->riskAssessment?->risk_category === 'SANGAT_TINGGI')->count(),
        ];

        $highRiskClaims = $claims
            ->filter(fn ($c) => ($c->riskAssessment?->pending_risk_score ?? 0) >= 61)
            ->sortByDesc(fn ($c) => $c->riskAssessment?->pending_risk_score ?? 0)
            ->take(20);

        $topDiagnoses = $claims->groupBy('primary_icd10')
            ->map(fn (Collection $g, $k) => [
                'code' => $k ?: 'KOSONG',
                'desc' => $g->first()->primary_icd10_desc ?? '-',
                'count' => $g->count(),
                'value' => (float) $g->sum('claim_value'),
            ])->sortByDesc('count')->take(10)->values();

        $topProcedures = $claims->flatMap(fn ($c) => $c->icd9cm_list ?? [])
            ->countBy()
            ->sortDesc()
            ->take(10);

        $severityBreakdown = $claims->groupBy('severity_level')
            ->map(fn (Collection $g, $s) => [
                'severity' => $s,
                'count' => $g->count(),
                'value' => (float) $g->sum('claim_value'),
                'avg_los' => round((float) $g->avg('los_days'), 1),
            ])->sortKeys();

        $topInacbg = $claims->groupBy('inacbg_code')
            ->map(fn (Collection $g, $code) => [
                'code' => $code ?: 'UNGROUPED',
                'desc' => $g->first()->inacbg_desc ?? '-',
                'count' => $g->count(),
                'value' => (float) $g->sum('claim_value'),
            ])->sortByDesc('value')->take(10)->values();

        $undercodingRecs = ClaimRecommendation::query()
            ->where(function ($q) {
                $q->where('issue_type', 'like', '%undercoding%')
                    ->orWhere('issue_type', 'like', '%prosedur%')
                    ->orWhere('issue_type', 'like', '%severity%');
            })
            ->orderByDesc('financial_impact')
            ->limit(15)
            ->get();

        $strategies = ClaimOptimizationStrategy::query()
            ->orderByRaw("FIELD(priority, 'KRITIS', 'TINGGI', 'SEDANG', 'RENDAH')")
            ->get();

        $actionPlans = ClaimActionPlan::query()
            ->orderByRaw("FIELD(priority, 'Kritis', 'Tinggi', 'Sedang', 'Rendah')")
            ->get();

        $financialTotals = [
            'current_claim_value' => $totalClaimValue,
            'approved_value' => (float) $claims->sum(fn ($c) => $c->financialAnalysis?->approved_value ?? 0),
            'actual_pending_value' => (float) $claims->sum(fn ($c) => $c->financialAnalysis?->actual_pending_value ?? 0),
            'rejected_value' => (float) $claims->sum(fn ($c) => $c->financialAnalysis?->rejected_value ?? 0),
            'potential_loss' => (float) $claims->sum(fn ($c) => $c->financialAnalysis?->potential_revenue_loss ?? 0),
            'conservative' => (float) $claims->sum(fn ($c) => $c->financialAnalysis?->conservative_optimization ?? 0),
            'moderate' => (float) $claims->sum(fn ($c) => $c->financialAnalysis?->moderate_optimization ?? 0),
            'potential_verified' => (float) $claims->sum(fn ($c) => $c->financialAnalysis?->potential_after_verification ?? 0),
            'tariff_gap' => $totalTarifInacbg - $totalTarifRs,
        ];

        $narrative = $import?->ai_executive_summary['narrative']
            ?? "Laporan analisis komprehensif Casemix mencakup {$totalClaims} klaim dengan nilai pengajuan Rp ".number_format($totalClaimValue, 0, ',', '.').'.';

        $provider = $import?->ai_executive_summary['provider'] ?? 'clinical_rule_engine';

        return compact(
            'hospitalName',
            'hospitalCode',
            'hospitalClass',
            'totalClaims',
            'totalClaimValue',
            'totalTarifInacbg',
            'totalTarifRs',
            'approvedClaims',
            'pendingActualClaims',
            'rejectedClaims',
            'riskBreakdown',
            'highRiskClaims',
            'topDiagnoses',
            'topProcedures',
            'severityBreakdown',
            'topInacbg',
            'undercodingRecs',
            'strategies',
            'actionPlans',
            'financialTotals',
            'narrative',
            'provider'
        );
    }
}
