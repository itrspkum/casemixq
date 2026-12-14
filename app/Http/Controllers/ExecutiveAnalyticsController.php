<?php

namespace App\Http\Controllers;

use App\Exports\ExecutiveAnalyticsExport;
use App\Models\CasemixClaim;
use App\Models\SystemSetting;
use App\Services\Casemix\AuditTrailService;
use App\Services\Casemix\ExecutiveAnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExecutiveAnalyticsController extends Controller
{
    public function opportunitiesRisks(Request $request, ExecutiveAnalyticsService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->getOpportunitiesAndRisks($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('executive.opportunities-risks', compact('data', 'filters', 'dpjpOptions'));
    }

    public function financialPerformance(Request $request, ExecutiveAnalyticsService $service): View
    {
        $filters = $this->extractFilters($request);
        $bedOverride = $request->filled('bed_capacity') ? max(1, (int) $request->input('bed_capacity')) : null;
        $claims = $service->getFilteredClaims($filters);
        $data = $service->getFinancialPerformanceAndOccupancy($claims, $bedOverride);
        $dpjpOptions = $this->dpjpOptions();

        return view('executive.financial-performance', compact('data', 'filters', 'dpjpOptions'));
    }

    public function updateBedCapacity(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'bed_capacity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $old = (string) SystemSetting::getValue('hospital_bed_count', '100');
        $new = (string) $validated['bed_capacity'];

        SystemSetting::setValue(
            'hospital_bed_count',
            $new,
            'hospital',
            false,
            'Kapasitas tempat tidur RS untuk estimasi BOR/okupansi'
        );

        $audit->log(
            action: 'executive_bed_capacity_updated',
            entityType: 'SystemSetting',
            description: "Kapasitas tempat tidur RS diperbarui dari {$old} menjadi {$new} TT.",
            oldValues: ['hospital_bed_count' => $old],
            newValues: ['hospital_bed_count' => $new],
            request: $request,
        );

        return redirect()
            ->route('executive.financial-performance')
            ->with('success', "Kapasitas tempat tidur berhasil diperbarui menjadi {$new} TT untuk estimasi BOR/okupansi.");
    }

    public function losPatterns(Request $request, ExecutiveAnalyticsService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->getLosPatterns($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('executive.los-patterns', compact('data', 'filters', 'dpjpOptions'));
    }

    public function diagnosisPatterns(Request $request, ExecutiveAnalyticsService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->getDiagnosisAndProcedurePatterns($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('executive.diagnosis-patterns', compact('data', 'filters', 'dpjpOptions'));
    }

    public function exportExcel(Request $request, ExecutiveAnalyticsService $service, AuditTrailService $audit): BinaryFileResponse
    {
        $filters = $this->extractFilters($request);

        $audit->log(
            action: 'executive_analytics_excel_exported',
            entityType: 'CasemixClaim',
            description: 'Laporan Excel Analisis Eksekutif diunduh.',
            newValues: $filters,
            request: $request,
        );

        return Excel::download(
            new ExecutiveAnalyticsExport($service, $filters),
            'Analisis_Eksekutif_Casemix_'.now()->format('Ymd_His').'.xlsx'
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

    protected function dpjpOptions(): Collection
    {
        return CasemixClaim::whereNotNull('dpjp_name')
            ->where('dpjp_name', '!=', '')
            ->distinct()
            ->orderBy('dpjp_name')
            ->pluck('dpjp_name');
    }
}
