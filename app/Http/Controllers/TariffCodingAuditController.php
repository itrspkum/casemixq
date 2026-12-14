<?php

namespace App\Http\Controllers;

use App\Exports\TariffCodingAuditExport;
use App\Models\CasemixClaim;
use App\Services\Casemix\AuditTrailService;
use App\Services\Casemix\TariffCodingAuditService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TariffCodingAuditController extends Controller
{
    public function icd10(Request $request, TariffCodingAuditService $service): View
    {
        $filters = $this->extractFilters($request);
        $enriched = $service->getEnrichedClaims($filters);
        $data = $service->auditIcd10($enriched);
        $dpjpOptions = $this->dpjpOptions();

        return view('tariff-coding.icd10', compact('data', 'filters', 'dpjpOptions'));
    }

    public function surgery(Request $request, TariffCodingAuditService $service): View
    {
        $filters = $this->extractFilters($request);
        $enriched = $service->getEnrichedClaims($filters);
        $data = $service->auditCategory($enriched, 'surgery');
        $dpjpOptions = $this->dpjpOptions();

        return view('tariff-coding.category', [
            'data' => $data,
            'filters' => $filters,
            'dpjpOptions' => $dpjpOptions,
            'pageHeading' => 'Audit Bedah / Operasi vs Komponen Tarif',
            'pageSubheading' => 'Cross-check prosedur bedah ICD-9-CM (01–86.xx) terhadap komponen biaya Prosedur Bedah (surgical_amt)',
        ]);
    }

    public function nonSurgery(Request $request, TariffCodingAuditService $service): View
    {
        $filters = $this->extractFilters($request);
        $enriched = $service->getEnrichedClaims($filters);
        $data = $service->auditCategory($enriched, 'non_surgery');
        $dpjpOptions = $this->dpjpOptions();

        return view('tariff-coding.category', [
            'data' => $data,
            'filters' => $filters,
            'dpjpOptions' => $dpjpOptions,
            'pageHeading' => 'Audit Prosedur Non-Bedah vs Komponen Tarif',
            'pageSubheading' => 'Cross-check prosedur non-bedah (HD, endoskopi, ventilator, rehabilitasi, injeksi) terhadap billing Prosedur Non-Bedah',
        ]);
    }

    public function blood(Request $request, TariffCodingAuditService $service): View
    {
        $filters = $this->extractFilters($request);
        $enriched = $service->getEnrichedClaims($filters);
        $data = $service->auditCategory($enriched, 'blood');
        $dpjpOptions = $this->dpjpOptions();

        return view('tariff-coding.category', [
            'data' => $data,
            'filters' => $filters,
            'dpjpOptions' => $dpjpOptions,
            'pageHeading' => 'Audit Pelayanan Darah (Transfusi) vs Komponen Tarif',
            'pageSubheading' => 'Cross-check kode transfusi darah (99.0x) terhadap billing Pelayanan Darah (blood_amt) dan jumlah kantong darah',
        ]);
    }

    public function crossCheck(Request $request, TariffCodingAuditService $service): View
    {
        $filters = $this->extractFilters($request);
        $enriched = $service->getEnrichedClaims($filters);
        $data = $service->buildCrossCheckMatrix($enriched);
        $dpjpOptions = $this->dpjpOptions();

        return view('tariff-coding.cross-check', compact('data', 'filters', 'dpjpOptions'));
    }

    public function exportExcel(Request $request, TariffCodingAuditService $service, AuditTrailService $audit): BinaryFileResponse
    {
        $filters = $this->extractFilters($request);

        $audit->log(
            action: 'tariff_coding_audit_excel',
            entityType: 'CasemixClaim',
            description: 'Laporan Excel Kesesuaian Tarif & Koding diunduh.',
            newValues: $filters,
            request: $request,
        );

        return Excel::download(
            new TariffCodingAuditExport($service, $filters),
            'Audit_Kesesuaian_Tarif_Koding_'.now()->format('Ymd_His').'.xlsx'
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
