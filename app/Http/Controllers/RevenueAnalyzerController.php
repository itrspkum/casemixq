<?php

namespace App\Http\Controllers;

use App\Models\CasemixClaim;
use App\Models\ClaimFinancialAnalysis;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RevenueAnalyzerController extends Controller
{
    public function index(Request $request): View
    {
        $dpjpOptions = CasemixClaim::query()
            ->whereNotNull('dpjp_name')
            ->where('dpjp_name', '!=', '')
            ->distinct()
            ->orderBy('dpjp_name')
            ->pluck('dpjp_name');

        $hasEmptyDpjp = CasemixClaim::query()
            ->where(function ($q) {
                $q->whereNull('dpjp_name')->orWhere('dpjp_name', '');
            })
            ->exists();

        $selectedDpjp = trim((string) (string) $request->input('dpjp_name'));
        $profitStatus = trim((string) (string) $request->input('profit_status'));
        $jenisPelayanan = trim((string) (string) $request->input('jenis_pelayanan'));
        $search = trim((string) (string) $request->input('search'));

        // Base query pada casemix_claims join/with financialAnalysis agar filter DPJP, tarif, untung/rugi akurat & cepat
        $applyFilters = function ($query, bool $includeDpjp = true) use ($selectedDpjp, $profitStatus, $jenisPelayanan, $search) {
            if ($includeDpjp && $selectedDpjp !== '') {
                if ($selectedDpjp === '__EMPTY__') {
                    $query->where(function ($q) {
                        $q->whereNull('casemix_claims.dpjp_name')->orWhere('casemix_claims.dpjp_name', '');
                    });
                } else {
                    $query->where('casemix_claims.dpjp_name', $selectedDpjp);
                }
            }
            if ($jenisPelayanan !== '') {
                $query->where('casemix_claims.jenis_pelayanan', $jenisPelayanan);
            }
            if ($profitStatus === 'untung') {
                $query->whereRaw('(casemix_claims.tarif_inacbg - casemix_claims.tarif_rs) > 0');
            } elseif ($profitStatus === 'rugi') {
                $query->whereRaw('(casemix_claims.tarif_inacbg - casemix_claims.tarif_rs) < 0');
            } elseif ($profitStatus === 'impas') {
                $query->whereRaw('(casemix_claims.tarif_inacbg - casemix_claims.tarif_rs) = 0');
            }
            if ($search !== '') {
                $like = '%'.$search.'%';
                $query->where(function ($q) use ($like) {
                    $q->where('casemix_claims.no_sep', 'like', $like)
                        ->orWhere('casemix_claims.poli_name', 'like', $like)
                        ->orWhere('casemix_claims.primary_icd10', 'like', $like)
                        ->orWhere('casemix_claims.dpjp_name', 'like', $like);
                });
            }
        };

        $claimsBase = CasemixClaim::query();
        $applyFilters($claimsBase, true);

        $claimAggregate = (clone $claimsBase)
            ->selectRaw('
                COUNT(*) as total_claims,
                COALESCE(SUM(tarif_inacbg), 0) as total_tarif_inacbg,
                COALESCE(SUM(tarif_rs), 0) as total_tarif_rs,
                COALESCE(SUM(tarif_inacbg - tarif_rs), 0) as net_profit_loss,
                SUM(CASE WHEN (tarif_inacbg - tarif_rs) > 0 THEN 1 ELSE 0 END) as profit_count,
                COALESCE(SUM(CASE WHEN (tarif_inacbg - tarif_rs) > 0 THEN (tarif_inacbg - tarif_rs) ELSE 0 END), 0) as profit_amount,
                SUM(CASE WHEN (tarif_inacbg - tarif_rs) < 0 THEN 1 ELSE 0 END) as loss_count,
                COALESCE(SUM(CASE WHEN (tarif_inacbg - tarif_rs) < 0 THEN (tarif_inacbg - tarif_rs) ELSE 0 END), 0) as loss_amount,
                SUM(CASE WHEN (tarif_inacbg - tarif_rs) = 0 THEN 1 ELSE 0 END) as breakeven_count
            ')
            ->first();

        $finBase = ClaimFinancialAnalysis::query()
            ->join('casemix_claims', 'claim_financial_analyses.claim_id', '=', 'casemix_claims.id');
        $applyFilters($finBase, true);

        $finAggregate = (clone $finBase)
            ->selectRaw('
                COALESCE(SUM(claim_financial_analyses.current_claim_value), 0) as current_claim_value,
                COALESCE(SUM(claim_financial_analyses.approved_value), 0) as approved_value,
                COALESCE(SUM(claim_financial_analyses.actual_pending_value), 0) as actual_pending_value,
                COALESCE(SUM(claim_financial_analyses.rejected_value), 0) as rejected_value,
                COALESCE(SUM(claim_financial_analyses.potential_revenue_loss), 0) as potential_revenue_loss,
                COALESCE(SUM(claim_financial_analyses.conservative_optimization), 0) as conservative_optimization,
                COALESCE(SUM(claim_financial_analyses.moderate_optimization), 0) as moderate_optimization,
                COALESCE(SUM(claim_financial_analyses.potential_after_verification), 0) as potential_after_verification,
                COALESCE(SUM(claim_financial_analyses.tariff_gap), 0) as tariff_gap
            ')
            ->first();

        $totals = [
            'total_claims' => (int) ($claimAggregate->total_claims ?? 0),
            'total_tarif_inacbg' => (float) ($claimAggregate->total_tarif_inacbg ?? 0),
            'total_tarif_rs' => (float) ($claimAggregate->total_tarif_rs ?? 0),
            'net_profit_loss' => (float) ($claimAggregate->net_profit_loss ?? 0),
            'profit_count' => (int) ($claimAggregate->profit_count ?? 0),
            'profit_amount' => (float) ($claimAggregate->profit_amount ?? 0),
            'loss_count' => (int) ($claimAggregate->loss_count ?? 0),
            'loss_amount' => (float) ($claimAggregate->loss_amount ?? 0),
            'breakeven_count' => (int) ($claimAggregate->breakeven_count ?? 0),
            'current_claim_value' => (float) ($finAggregate->current_claim_value ?? 0),
            'approved_value' => (float) ($finAggregate->approved_value ?? 0),
            'actual_pending_value' => (float) ($finAggregate->actual_pending_value ?? 0),
            'rejected_value' => (float) ($finAggregate->rejected_value ?? 0),
            'potential_revenue_loss' => (float) ($finAggregate->potential_revenue_loss ?? 0),
            'conservative_optimization' => (float) ($finAggregate->conservative_optimization ?? 0),
            'moderate_optimization' => (float) ($finAggregate->moderate_optimization ?? 0),
            'potential_after_verification' => (float) ($finAggregate->potential_after_verification ?? 0),
            'tariff_gap' => (float) ($finAggregate->tariff_gap ?? 0),
        ];

        $reviewBuckets = (clone $finBase)
            ->select(
                'claim_financial_analyses.recommended_review_type',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(claim_financial_analyses.potential_after_verification) as potential')
            )
            ->groupBy('claim_financial_analyses.recommended_review_type')
            ->orderByDesc('potential')
            ->get();

        // Rekap per Dokter DPJP (untung vs rugi)
        $dpjpSummaryQuery = CasemixClaim::query();
        $applyFilters($dpjpSummaryQuery, true);

        $dpjpSummary = $dpjpSummaryQuery
            ->selectRaw("
                COALESCE(NULLIF(dpjp_name, ''), '__EMPTY__') as dpjp_key,
                COALESCE(NULLIF(dpjp_name, ''), 'Tanpa DPJP') as dpjp_label,
                COUNT(*) as total_claims,
                SUM(CASE WHEN (tarif_inacbg - tarif_rs) > 0 THEN 1 ELSE 0 END) as profit_count,
                SUM(CASE WHEN (tarif_inacbg - tarif_rs) < 0 THEN 1 ELSE 0 END) as loss_count,
                SUM(CASE WHEN (tarif_inacbg - tarif_rs) = 0 THEN 1 ELSE 0 END) as breakeven_count,
                COALESCE(SUM(tarif_inacbg), 0) as total_tarif_inacbg,
                COALESCE(SUM(tarif_rs), 0) as total_tarif_rs,
                COALESCE(SUM(tarif_inacbg - tarif_rs), 0) as net_diff
            ")
            ->groupBy('dpjp_key', 'dpjp_label')
            ->orderBy('net_diff')
            ->get();

        // Daftar klaim rinci sesuai filter (menampilkan status Untung / Rugi / Impas per SEP & DPJP)
        $claimsQuery = CasemixClaim::with(['financialAnalysis', 'riskAssessment']);
        $applyFilters($claimsQuery, true);

        $claims = $claimsQuery
            ->orderByRaw('(tarif_inacbg - tarif_rs) ASC')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('revenue.index', compact(
            'dpjpOptions',
            'hasEmptyDpjp',
            'selectedDpjp',
            'profitStatus',
            'jenisPelayanan',
            'search',
            'totals',
            'reviewBuckets',
            'dpjpSummary',
            'claims'
        ));
    }
}
