<?php

namespace App\Http\Controllers;

use App\Models\CasemixClaim;
use App\Models\ClaimGrouping;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InacbgAnalysisController extends Controller
{
    public function index(): View
    {
        $severitySummary = CasemixClaim::select('severity_level', DB::raw('COUNT(*) as total'), DB::raw('SUM(claim_value) as total_value'), DB::raw('AVG(los_days) as avg_los'))
            ->groupBy('severity_level')
            ->orderBy('severity_level')
            ->get();

        $cmgSummary = ClaimGrouping::query()
            ->join('casemix_claims', 'claim_groupings.claim_id', '=', 'casemix_claims.id')
            ->select(
                'claim_groupings.cmg_code',
                DB::raw('MAX(claim_groupings.cmg_desc) as cmg_desc'),
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(casemix_claims.claim_value) as total_value')
            )
            ->groupBy('claim_groupings.cmg_code')
            ->orderByDesc('total_value')
            ->get();

        $groupingReviews = ClaimGrouping::with(['claim.financialAnalysis'])
            ->where('grouping_match_status', '!=', 'match')
            ->paginate(20)
            ->withQueryString();

        return view('inacbg.index', compact('severitySummary', 'cmgSummary', 'groupingReviews'));
    }
}
