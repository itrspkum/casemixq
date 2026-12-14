<?php

namespace App\Http\Controllers;

use App\Exports\VisitLosAnalysisExport;
use App\Models\CasemixClaim;
use App\Services\Casemix\AuditTrailService;
use App\Services\Casemix\VisitLosAnalysisService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class VisitLosAnalysisController extends Controller
{
    public function radar(Request $request, VisitLosAnalysisService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->analyzeRadarAndVisitPatterns($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('visit-los.radar', compact('data', 'filters', 'dpjpOptions'));
    }

    public function severityHighLos(Request $request, VisitLosAnalysisService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->analyzeSeverity3AndHighLos($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('visit-los.severity-high-los', compact('data', 'filters', 'dpjpOptions'));
    }

    public function mildLowLos(Request $request, VisitLosAnalysisService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->analyzeMildAndLowLos($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('visit-los.mild-low-los', compact('data', 'filters', 'dpjpOptions'));
    }

    public function oneDayTherapy(Request $request, VisitLosAnalysisService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->analyzeOneDayAndTherapySessions($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('visit-los.one-day-therapy', compact('data', 'filters', 'dpjpOptions'));
    }

    public function exportExcel(Request $request, VisitLosAnalysisService $service, AuditTrailService $audit): BinaryFileResponse
    {
        $filters = $this->extractFilters($request);

        $audit->log(
            action: 'visit_los_excel_exported',
            entityType: 'CasemixClaim',
            description: 'Laporan Excel Analisis Kunjungan & LOS diunduh.',
            newValues: $filters,
            request: $request,
        );

        return Excel::download(
            new VisitLosAnalysisExport($service, $filters),
            'Analisis_Kunjungan_dan_LOS_'.now()->format('Ymd_His').'.xlsx'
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
