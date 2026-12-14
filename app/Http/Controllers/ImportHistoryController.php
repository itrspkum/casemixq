<?php

namespace App\Http\Controllers;

use App\Models\CasemixImport;
use App\Services\Casemix\AuditTrailService;
use App\Services\Casemix\ClaimIngestionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ImportHistoryController extends Controller
{
    public function index(): View
    {
        $imports = CasemixImport::with(['user', 'parserProfile'])
            ->withCount(['claims', 'recommendations'])
            ->latest()
            ->paginate(15);

        return view('history.index', compact('imports'));
    }

    public function reanalyze(Request $request, CasemixImport $import, ClaimIngestionService $ingestionService, AuditTrailService $audit): RedirectResponse
    {
        $ingestionService->processImport($import);

        $audit->log(
            action: 'import_reanalyzed',
            entityType: 'CasemixImport',
            entityId: $import->id,
            description: "Analisis ulang dijalankan pada batch {$import->batch_code}.",
            request: $request,
        );

        return back()->with('success', "Batch {$import->batch_code} berhasil dianalisis ulang.");
    }

    public function destroy(Request $request, CasemixImport $import, AuditTrailService $audit): RedirectResponse
    {
        $batch = $import->batch_code;
        if ($import->stored_path && Storage::disk('local')->exists($import->stored_path)) {
            Storage::disk('local')->delete($import->stored_path);
        }
        $import->delete();

        $audit->log(
            action: 'import_deleted',
            entityType: 'CasemixImport',
            description: "Batch {$batch} beserta file TXT privat dihapus.",
            request: $request,
        );

        return back()->with('success', "Riwayat batch {$batch} berhasil dihapus.");
    }
}
