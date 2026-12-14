<?php

namespace App\Http\Controllers;

use App\Exports\FinancialMetricsExport;
use App\Models\CasemixClaim;
use App\Services\Casemix\AuditTrailService;
use App\Services\Casemix\FinancialMetricsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FinancialMetricsController extends Controller
{
    public function dpjp(Request $request, FinancialMetricsService $metricsService): View
    {
        $filters = $this->extractFilters($request);
        $enriched = $metricsService->getEnrichedClaims($filters);
        $dpjpRows = $metricsService->getDpjpMetrics($enriched);
        $dpjpOptions = $this->dpjpOptions();

        $summary = [
            'total_doctors' => $dpjpRows->count(),
            'total_visits' => $enriched->count(),
            'total_inacbg' => (float) $enriched->sum('tarif_inacbg'),
            'total_rs' => (float) $enriched->sum('tarif_rs'),
            'total_diff' => (float) $enriched->sum('selisih_klaim'),
            'total_topup' => (float) $enriched->sum('potential_topup_opt'),
        ];

        return view('financial-metrics.dpjp', compact('dpjpRows', 'summary', 'dpjpOptions', 'filters'));
    }

    public function arppArpv(Request $request, FinancialMetricsService $metricsService): View
    {
        $filters = $this->extractFilters($request);
        $enriched = $metricsService->getEnrichedClaims($filters);
        $arppArpv = $metricsService->getArppArpvMetrics($enriched);
        $dpjpOptions = $this->dpjpOptions();

        return view('financial-metrics.arpp-arpv', compact('arppArpv', 'dpjpOptions', 'filters'));
    }

    public function inacbg(Request $request, FinancialMetricsService $metricsService): View
    {
        $filters = $this->extractFilters($request);
        $enriched = $metricsService->getEnrichedClaims($filters);
        $inacbgMetrics = $metricsService->getInacbgCostMetrics($enriched);
        $dpjpOptions = $this->dpjpOptions();

        return view('financial-metrics.inacbg', compact('inacbgMetrics', 'dpjpOptions', 'filters'));
    }

    public function topUp(Request $request, FinancialMetricsService $metricsService): View
    {
        $filters = $this->extractFilters($request);
        $enriched = $metricsService->getEnrichedClaims($filters);
        $deepMetrics = $metricsService->getTopUpAndDeepMetrics($enriched);
        $dpjpOptions = $this->dpjpOptions();

        return view('financial-metrics.topup', compact('deepMetrics', 'dpjpOptions', 'filters'));
    }

    public function exportExcel(Request $request, FinancialMetricsService $metricsService, AuditTrailService $audit): BinaryFileResponse
    {
        $filters = $this->extractFilters($request);

        $audit->log(
            action: 'financial_metrics_excel_exported',
            entityType: 'CasemixClaim',
            description: 'Laporan Excel Metrik Keuangan Casemix diunduh.',
            newValues: $filters,
            request: $request,
        );

        return Excel::download(
            new FinancialMetricsExport($metricsService, $filters),
            'Metrik_Keuangan_Casemix_'.now()->format('Ymd_His').'.xlsx'
        );
    }

    protected function extractFilters(Request $request): array
    {
        return [
            'jenis_pelayanan' => trim((string) $request->string('jenis_pelayanan')),
            'dpjp_name' => trim((string) $request->string('dpjp_name')),
            'search' => trim((string) $request->string('search')),
        ];
    }

    protected function dpjpOptions()
    {
        return CasemixClaim::whereNotNull('dpjp_name')
            ->where('dpjp_name', '!=', '')
            ->distinct()
            ->orderBy('dpjp_name')
            ->pluck('dpjp_name');
    }
}
