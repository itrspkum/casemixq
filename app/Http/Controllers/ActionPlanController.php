<?php

namespace App\Http\Controllers;

use App\Models\CasemixImport;
use App\Models\ClaimActionPlan;
use App\Services\Casemix\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActionPlanController extends Controller
{
    public function index(Request $request): View
    {
        $query = ClaimActionPlan::with(['import', 'creator', 'updater']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $plans = $query->latest()->paginate(20)->withQueryString();
        $statusCounts = [
            'belum_dikerjakan' => ClaimActionPlan::where('status', 'belum_dikerjakan')->count(),
            'sedang_dikerjakan' => ClaimActionPlan::where('status', 'sedang_dikerjakan')->count(),
            'selesai' => ClaimActionPlan::where('status', 'selesai')->count(),
            'perlu_evaluasi' => ClaimActionPlan::where('status', 'perlu_evaluasi')->count(),
        ];

        return view('action-plans.index', compact('plans', 'statusCounts'));
    }

    public function store(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'finding' => ['required', 'string'],
            'recommendation' => ['required', 'string'],
            'pic' => ['required', 'string', 'max:120'],
            'priority' => ['required', 'in:Kritis,Tinggi,Sedang,Rendah'],
            'target_days' => ['required', 'integer', 'min:1', 'max:365'],
            'success_indicator' => ['required', 'string'],
        ]);

        $activeImportId = CasemixImport::where('status', 'analyzed')->latest()->value('id');

        $plan = ClaimActionPlan::create(array_merge($validated, [
            'import_id' => $activeImportId,
            'due_date' => now()->addDays((int) $validated['target_days'])->toDateString(),
            'status' => 'belum_dikerjakan',
            'created_by' => $request->user()->id,
        ]));

        $audit->log(
            action: 'action_plan_created',
            entityType: 'ClaimActionPlan',
            entityId: $plan->id,
            description: "Rencana tindak lanjut baru dibuat: {$plan->title} (PIC: {$plan->pic}).",
            request: $request,
        );

        return back()->with('success', 'Rencana tindak lanjut berhasil ditambahkan.');
    }

    public function updateStatus(Request $request, ClaimActionPlan $actionPlan, AuditTrailService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:belum_dikerjakan,sedang_dikerjakan,selesai,perlu_evaluasi'],
            'progress_notes' => ['nullable', 'string'],
        ]);

        $old = $actionPlan->status;
        $actionPlan->update([
            'status' => $validated['status'],
            'progress_notes' => $validated['progress_notes'] ?? $actionPlan->progress_notes,
            'updated_by' => $request->user()->id,
        ]);

        $audit->log(
            action: 'action_plan_updated',
            entityType: 'ClaimActionPlan',
            entityId: $actionPlan->id,
            description: "Status Action Plan '{$actionPlan->title}' diubah dari {$old} ke {$validated['status']}.",
            oldValues: ['status' => $old],
            newValues: ['status' => $validated['status']],
            request: $request,
        );

        return back()->with('success', 'Status monitoring Action Plan diperbarui.');
    }
}
