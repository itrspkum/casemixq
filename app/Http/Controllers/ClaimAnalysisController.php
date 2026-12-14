<?php

namespace App\Http\Controllers;

use App\Models\CasemixClaim;
use App\Models\CasemixImport;
use App\Models\ClaimRecommendation;
use App\Services\Casemix\AuditTrailService;
use App\Services\Casemix\FinancialMetricsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClaimAnalysisController extends Controller
{
    public function index(Request $request): View
    {
        $dpjpOptions = CasemixClaim::whereNotNull('dpjp_name')
            ->where('dpjp_name', '!=', '')
            ->distinct()
            ->orderBy('dpjp_name')
            ->pluck('dpjp_name');

        $query = CasemixClaim::with(['riskAssessment', 'financialAnalysis', 'grouping'])
            ->withCount('recommendations');

        if ($request->filled('dpjp_name')) {
            $dpjp = $request->string('dpjp_name')->toString();
            if ($dpjp === '__EMPTY__') {
                $query->where(fn ($q) => $q->whereNull('dpjp_name')->orWhere('dpjp_name', ''));
            } else {
                $query->where('dpjp_name', $dpjp);
            }
        }
        if ($request->filled('profit_status')) {
            match ($request->string('profit_status')->toString()) {
                'untung' => $query->whereRaw('(tarif_inacbg - tarif_rs) > 0'),
                'rugi' => $query->whereRaw('(tarif_inacbg - tarif_rs) < 0'),
                'impas' => $query->whereRaw('(tarif_inacbg - tarif_rs) = 0'),
                default => null,
            };
        }
        if ($request->filled('jenis_pelayanan')) {
            $query->where('jenis_pelayanan', $request->string('jenis_pelayanan'));
        }
        if ($request->filled('claim_status')) {
            $query->where('claim_status', $request->string('claim_status'));
        }
        if ($request->filled('search')) {
            $rawSearch = $request->string('search')->trim()->toString();
            $s = '%'.$rawSearch.'%';
            $sLower = '%'.mb_strtolower($rawSearch).'%';
            $query->where(function ($q) use ($s, $sLower) {
                $q->where('no_sep', 'like', $s)
                    ->orWhere('patient_name_search', 'like', $sLower)
                    ->orWhere('primary_icd10', 'like', $s)
                    ->orWhere('inacbg_code', 'like', $s)
                    ->orWhere('dpjp_name', 'like', $s);
            });
        }

        $claims = $query->latest('id')->paginate(25)->withQueryString();

        return view('analysis.index', compact('claims', 'dpjpOptions'));
    }

    public function show(CasemixClaim $claim): View
    {
        $claim->load([
            'import',
            'diagnoses',
            'procedures',
            'grouping',
            'tariff',
            'riskAssessment',
            'recommendations.updater',
            'financialAnalysis',
            'purification',
            'fragmentationVisit.episode',
        ]);

        $txtContext = $claim->extractTxtContext();
        $billingLabels = FinancialMetricsService::BILLING_LABELS;

        return view('analysis.show', compact('claim', 'txtContext', 'billingLabels'));
    }

    public function updateRecommendationStatus(
        Request $request,
        ClaimRecommendation $recommendation,
        AuditTrailService $audit
    ): RedirectResponse {
        $validated = $request->validate([
            'followup_status' => ['required', 'in:open,in_review,doctor_clarification,coder_updated,resolved,dismissed'],
        ]);

        $oldStatus = $recommendation->followup_status;
        $recommendation->update([
            'followup_status' => $validated['followup_status'],
            'updated_by' => $request->user()->id,
            'followup_updated_at' => now(),
        ]);

        $audit->log(
            action: 'recommendation_status_updated',
            entityType: 'ClaimRecommendation',
            entityId: $recommendation->id,
            noSep: $recommendation->no_sep,
            description: "Status tindak lanjut temuan {$recommendation->issue_type} diubah dari {$oldStatus} ke {$validated['followup_status']}.",
            oldValues: ['followup_status' => $oldStatus],
            newValues: ['followup_status' => $validated['followup_status']],
            request: $request,
        );

        return back()->with('success', 'Status tindak lanjut temuan berhasil diperbarui.');
    }

    public function markMedicalRecordVerified(Request $request, CasemixClaim $claim, AuditTrailService $audit): RedirectResponse
    {
        $claim->update([
            'has_medical_record_attached' => true,
            'verification_status' => 'verified',
        ]);

        $claim->riskAssessment?->update([
            'verification_label' => 'TERVERIFIKASI BERKAS MEDIS',
        ]);

        $audit->log(
            action: 'claim_medical_record_verified',
            entityType: 'CasemixClaim',
            entityId: $claim->id,
            noSep: $claim->no_sep,
            description: "Klaim SEP {$claim->no_sep} ditandai telah diverifikasi terhadap rekam medis.",
            request: $request,
        );

        return back()->with('success', "Klaim SEP {$claim->no_sep} berhasil ditandai terverifikasi rekam medis.");
    }
}
