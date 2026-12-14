<?php

namespace App\Http\Controllers;

use App\Exports\ClaimRecapExport;
use App\Models\CasemixClaim;
use App\Services\Casemix\AuditTrailService;
use App\Services\Casemix\ClaimRecapService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ClaimRecapController extends Controller
{
    public function summary(Request $request, ClaimRecapService $service): View
    {
        $filters = $this->extractFilters($request);
        $data = $service->getSummaryAndTrends($filters);
        $dpjpOptions = $this->dpjpOptions();

        return view('claim-recap.summary', compact('data', 'filters', 'dpjpOptions'));
    }

    public function cmg(Request $request, ClaimRecapService $service): View
    {
        $filters = $this->extractFilters($request);
        $data = $service->getCmgPatientBreakdown($filters);
        $dpjpOptions = $this->dpjpOptions();

        return view('claim-recap.cmg', compact('data', 'filters', 'dpjpOptions'));
    }

    public function submissions(Request $request, ClaimRecapService $service): View
    {
        $filters = $this->extractFilters($request);
        $data = $service->getResourceSubmissionsRecap($filters);
        $dpjpOptions = $this->dpjpOptions();

        return view('claim-recap.submissions', compact('data', 'filters', 'dpjpOptions'));
    }

    public function explore(Request $request, ClaimRecapService $service): View
    {
        $filters = array_merge($this->extractFilters($request), [
            'kelas_rawat' => trim((string) $request->string('kelas_rawat')),
            'severity_level' => $request->has('severity_level') && $request->input('severity_level') !== ''
                ? $request->input('severity_level')
                : '',
            'cmg_code' => trim((string) $request->string('cmg_code')),
            'claim_status' => trim((string) $request->string('claim_status')),
            'date_from' => trim((string) $request->string('date_from')),
            'date_to' => trim((string) $request->string('date_to')),
        ]);

        $claims = $service->exploreClaims($filters, 25);
        $dpjpOptions = $this->dpjpOptions();
        $cmgLabels = ClaimRecapService::CMG_LABELS;

        return view('claim-recap.explore', compact('claims', 'filters', 'dpjpOptions', 'cmgLabels'));
    }

    public function exportExcel(Request $request, ClaimRecapService $service, AuditTrailService $audit): BinaryFileResponse
    {
        $filters = $this->extractFilters($request);

        $audit->log(
            action: 'claim_recap_excel_exported',
            entityType: 'CasemixClaim',
            description: 'Laporan Excel Rekap & Ringkasan Klaim diunduh.',
            newValues: $filters,
            request: $request,
        );

        return Excel::download(
            new ClaimRecapExport($service, $filters),
            'Rekap_Ringkasan_Klaim_'.now()->format('Ymd_His').'.xlsx'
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
