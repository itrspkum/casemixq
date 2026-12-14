<?php

namespace App\Http\Controllers;

use App\Models\CasemixClaim;
use App\Models\CasemixImport;
use App\Models\ClaimFinancialAnalysis;
use App\Models\ClaimOptimizationStrategy;
use App\Models\ClaimRecommendation;
use App\Models\ClaimRiskAssessment;
use App\Models\FragmentationNotification;
use App\Models\FragmentationVisit;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $activeImports = CasemixImport::where('status', 'analyzed')->orderBy('id')->get();
        $activeImport = $activeImports->last();
        $activeFilenames = $activeImports->pluck('original_filename')->filter()->implode(', ');

        $totalClaims = CasemixClaim::count();
        $totalClaimValue = (float) CasemixClaim::sum('claim_value');
        $avgClaimValue = $totalClaims > 0 ? round($totalClaimValue / $totalClaims, 2) : 0;

        $highRiskCount = ClaimRiskAssessment::whereIn('risk_category', ['TINGGI', 'SANGAT_TINGGI'])->count();
        $riskPercent = $totalClaims > 0 ? round(($highRiskCount / $totalClaims) * 100, 1) : 0;

        $actualPendingCount = CasemixClaim::where('claim_status', 'pending_actual')->count();
        $actualPendingValue = (float) CasemixClaim::where('claim_status', 'pending_actual')->sum('claim_value');

        $potentialLoss = (float) ClaimFinancialAnalysis::sum('potential_revenue_loss');
        $potentialOptModerate = (float) ClaimFinancialAnalysis::sum('moderate_optimization');
        $potentialOptMax = (float) ClaimFinancialAnalysis::sum('potential_after_verification');

        // Top 10 INA-CBG groups
        $topInacbg = CasemixClaim::select('inacbg_code', DB::raw('MAX(inacbg_desc) as inacbg_desc'), DB::raw('COUNT(*) as total'), DB::raw('SUM(claim_value) as total_value'))
            ->whereNotNull('inacbg_code')
            ->groupBy('inacbg_code')
            ->orderByDesc('total_value')
            ->limit(10)
            ->get();

        // Monthly trend (service_date)
        $monthlyTrend = CasemixClaim::select(
            DB::raw("DATE_FORMAT(COALESCE(service_date, created_at), '%Y-%m') as ym"),
            DB::raw('COUNT(*) as claim_count'),
            DB::raw('SUM(claim_value) as total_value'),
            DB::raw("SUM(CASE WHEN claim_status = 'pending_actual' THEN claim_value ELSE 0 END) as pending_value")
        )
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        // Risk distribution for Pending chart
        $riskDistribution = ClaimRiskAssessment::select('risk_category', DB::raw('COUNT(*) as total'))
            ->groupBy('risk_category')
            ->pluck('total', 'risk_category')
            ->all();

        // RI vs RJ comparison
        $serviceComparison = CasemixClaim::select(
            DB::raw("COALESCE(jenis_pelayanan, 'LAINNYA') as jenis"),
            DB::raw('COUNT(*) as total'),
            DB::raw('SUM(claim_value) as total_value'),
            DB::raw('AVG(los_days) as avg_los')
        )
            ->groupBy('jenis')
            ->get()
            ->keyBy('jenis');

        // Top Issues
        $topIssues = ClaimRecommendation::select('issue_type', DB::raw('COUNT(*) as total'), DB::raw('SUM(COALESCE(financial_impact, 0)) as impact'))
            ->groupBy('issue_type')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        // Executive Recommendations
        $priorityStrategies = ClaimOptimizationStrategy::orderByRaw("FIELD(priority, 'KRITIS', 'TINGGI', 'SEDANG', 'RENDAH')")
            ->limit(5)
            ->get();

        $fragmentationUnreadNotifications = FragmentationNotification::where('is_read', false)->latest()->get();
        $fragmentationRedCount = FragmentationVisit::where('status_color', 'red')->count();

        return view('dashboard.index', compact(
            'activeImport',
            'activeImports',
            'activeFilenames',
            'totalClaims',
            'totalClaimValue',
            'avgClaimValue',
            'highRiskCount',
            'riskPercent',
            'actualPendingCount',
            'actualPendingValue',
            'potentialLoss',
            'potentialOptModerate',
            'potentialOptMax',
            'topInacbg',
            'monthlyTrend',
            'riskDistribution',
            'serviceComparison',
            'topIssues',
            'priorityStrategies',
            'fragmentationUnreadNotifications',
            'fragmentationRedCount'
        ));
    }
}
