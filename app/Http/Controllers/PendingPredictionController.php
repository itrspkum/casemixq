<?php

namespace App\Http\Controllers;

use App\Models\ClaimRiskAssessment;
use App\Services\Casemix\PendingPredictionEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PendingPredictionController extends Controller
{
    public function index(Request $request): View
    {
        $query = ClaimRiskAssessment::with(['claim']);

        if ($request->filled('risk_category')) {
            $query->where('risk_category', (string) $request->input('risk_category'));
        }
        if ($request->filled('mode')) {
            if ((string) $request->input('mode') === 'actual') {
                $query->where('is_actual_pending', true);
            } elseif ((string) $request->input('mode') === 'predicted') {
                $query->where('is_actual_pending', false);
            }
        }

        $assessments = (clone $query)->orderByDesc('pending_risk_score')->paginate(25)->withQueryString();

        $tierCounts = ClaimRiskAssessment::select('risk_category', DB::raw('COUNT(*) as total'))
            ->groupBy('risk_category')
            ->pluck('total', 'risk_category')
            ->all();

        $actualCount = ClaimRiskAssessment::where('is_actual_pending', true)->count();
        $predictedHighCount = ClaimRiskAssessment::where('is_actual_pending', false)->whereIn('risk_category', ['TINGGI', 'SANGAT_TINGGI'])->count();

        $categoryBreakdown = ClaimRiskAssessment::select('primary_pending_type', DB::raw('COUNT(*) as total'), DB::raw('AVG(pending_risk_score) as avg_score'))
            ->groupBy('primary_pending_type')
            ->orderByDesc('total')
            ->get();

        $categoryLabels = PendingPredictionEngine::CATEGORIES;

        return view('pending.index', compact(
            'assessments',
            'tierCounts',
            'actualCount',
            'predictedHighCount',
            'categoryBreakdown',
            'categoryLabels'
        ));
    }
}
