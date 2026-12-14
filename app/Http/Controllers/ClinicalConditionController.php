<?php

namespace App\Http\Controllers;

use App\Models\CasemixClaim;
use App\Services\Casemix\ClinicalConditionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClinicalConditionController extends Controller
{
    public function dmAmputation(Request $request, ClinicalConditionService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->analyzeDmUlcerAmputation($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('clinical-conditions.dm-amputation', compact('data', 'filters', 'dpjpOptions'));
    }

    public function dmNeuropathy(Request $request, ClinicalConditionService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->analyzeDmNeuropathyPnpk($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('clinical-conditions.dm-neuropathy', compact('data', 'filters', 'dpjpOptions'));
    }

    public function hai(Request $request, ClinicalConditionService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->analyzeNosocomialInfections($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('clinical-conditions.hai', compact('data', 'filters', 'dpjpOptions'));
    }

    public function appendicitis(Request $request, ClinicalConditionService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->analyzeAppendicitis($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('clinical-conditions.appendicitis', compact('data', 'filters', 'dpjpOptions'));
    }

    public function procedureFrequency(Request $request, ClinicalConditionService $service): View
    {
        $filters = $this->extractFilters($request);
        $claims = $service->getFilteredClaims($filters);
        $data = $service->analyzeProcedureFrequency($claims);
        $dpjpOptions = $this->dpjpOptions();

        return view('clinical-conditions.procedure-frequency', compact('data', 'filters', 'dpjpOptions'));
    }

    protected function extractFilters(Request $request): array
    {
        return [
            'jenis_pelayanan' => trim((string) (string) $request->input('jenis_pelayanan')),
            'dpjp_name' => trim((string) (string) $request->input('dpjp_name')),
            'search' => trim((string) (string) $request->input('search')),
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
