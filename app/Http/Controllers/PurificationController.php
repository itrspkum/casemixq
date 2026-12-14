<?php

namespace App\Http\Controllers;

use App\Exports\PurificationReportExport;
use App\Models\CasemixClaim;
use App\Models\ClaimPurification;
use App\Models\PurificationHoliday;
use App\Models\SystemSetting;
use App\Services\Casemix\AuditTrailService;
use App\Services\Casemix\PurificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PurificationController extends Controller
{
    public function index(Request $request, PurificationService $purificationService): View
    {
        $this->ensureSynced($purificationService);

        $totalClaims = ClaimPurification::count();
        $cleanCount = ClaimPurification::where('purification_status', 'BERSIH')->count();
        $needsFixCount = ClaimPurification::where('purification_status', 'PERLU_PERBAIKAN')->count();
        $highRiskCount = ClaimPurification::where('purification_status', 'TIDAK_LAYAK_AJU')->count();
        $duplicateCount = ClaimPurification::where('is_duplicate', true)->count();
        $incompleteCount = ClaimPurification::where('is_incomplete', true)->count();
        $holidayCount = ClaimPurification::where('is_holiday_sep', true)->count();
        $avgScore = $totalClaims > 0 ? round((float) ClaimPurification::avg('cleanliness_score'), 1) : 100;

        $kpis = compact(
            'totalClaims',
            'cleanCount',
            'needsFixCount',
            'highRiskCount',
            'duplicateCount',
            'incompleteCount',
            'holidayCount',
            'avgScore'
        );

        $dpjpOptions = CasemixClaim::whereNotNull('dpjp_name')
            ->where('dpjp_name', '!=', '')
            ->distinct()
            ->orderBy('dpjp_name')
            ->pluck('dpjp_name');

        $query = ClaimPurification::with('claim')
            ->orderBy('cleanliness_score')
            ->orderBy('id');

        if ($request->filled('issue_category')) {
            match ($request->string('issue_category')->toString()) {
                'duplicate' => $query->where('is_duplicate', true),
                'incomplete' => $query->where('is_incomplete', true),
                'holiday' => $query->where('is_holiday_sep', true),
                'clean' => $query->where('purification_status', 'BERSIH'),
                default => null,
            };
        }
        if ($request->filled('purification_status')) {
            $query->where('purification_status', $request->string('purification_status')->toString());
        }
        if ($request->filled('followup_status')) {
            $query->where('followup_status', $request->string('followup_status')->toString());
        }
        if ($request->filled('jenis_pelayanan')) {
            $jp = $request->string('jenis_pelayanan')->toString();
            $query->whereHas('claim', fn ($q) => $q->where('jenis_pelayanan', $jp));
        }
        if ($request->filled('dpjp_name')) {
            $dpjp = $request->string('dpjp_name')->toString();
            $query->whereHas('claim', fn ($q) => $q->where('dpjp_name', $dpjp));
        }
        if ($request->filled('search')) {
            $s = '%'.trim((string) $request->string('search')).'%';
            $query->where(function ($q) use ($s) {
                $q->where('no_sep', 'like', $s)
                    ->orWhere('holiday_name', 'like', $s)
                    ->orWhereHas('claim', function ($cq) use ($s) {
                        $cq->where('primary_icd10', 'like', $s)
                            ->orWhere('poli_name', 'like', $s)
                            ->orWhere('dpjp_name', 'like', $s)
                            ->orWhere('patient_name_search', 'like', mb_strtolower($s));
                    });
            });
        }

        $purifications = $query->paginate(20)->withQueryString();
        $statuses = ClaimPurification::STATUSES;
        $followupStatuses = ClaimPurification::FOLLOWUP_STATUSES;

        return view('purification.index', compact(
            'kpis',
            'dpjpOptions',
            'purifications',
            'statuses',
            'followupStatuses'
        ));
    }

    public function holidays(Request $request, PurificationService $purificationService): View
    {
        $this->ensureSynced($purificationService);

        $baseHoliday = ClaimPurification::where('is_holiday_sep', true);
        $totalHolidaySeps = (clone $baseHoliday)->count();
        $rjHolidayCount = (clone $baseHoliday)->whereHas('claim', fn ($q) => $q->where('jenis_pelayanan', 'RJ'))->count();
        $riHolidayCount = (clone $baseHoliday)->whereHas('claim', fn ($q) => $q->where('jenis_pelayanan', 'RI'))->count();
        $verifiedReadyCount = (clone $baseHoliday)->where('followup_status', 'siap_diajukan')->count();

        $holidayKpis = compact('totalHolidaySeps', 'rjHolidayCount', 'riHolidayCount', 'verifiedReadyCount');

        $query = ClaimPurification::with('claim')
            ->where('is_holiday_sep', true)
            ->orderByDesc('sep_issue_date')
            ->orderBy('cleanliness_score');

        if ($request->filled('holiday_type')) {
            $query->where('holiday_type', $request->string('holiday_type')->toString());
        }
        if ($request->filled('jenis_pelayanan')) {
            $jp = $request->string('jenis_pelayanan')->toString();
            $query->whereHas('claim', fn ($q) => $q->where('jenis_pelayanan', $jp));
        }
        if ($request->filled('followup_status')) {
            $query->where('followup_status', $request->string('followup_status')->toString());
        }
        if ($request->filled('search')) {
            $s = '%'.trim((string) $request->string('search')).'%';
            $query->where(function ($q) use ($s) {
                $q->where('no_sep', 'like', $s)
                    ->orWhere('holiday_name', 'like', $s)
                    ->orWhereHas('claim', function ($cq) use ($s) {
                        $cq->where('poli_name', 'like', $s)
                            ->orWhere('dpjp_name', 'like', $s)
                            ->orWhere('primary_icd10', 'like', $s);
                    });
            });
        }

        $holidaySeps = $query->paginate(20)->withQueryString();
        $holidays = PurificationHoliday::orderBy('holiday_date')->get();
        $saturdayIsHoliday = SystemSetting::getValue('purification_saturday_holiday', '0') === '1';
        $followupStatuses = ClaimPurification::FOLLOWUP_STATUSES;

        return view('purification.holidays', compact(
            'holidayKpis',
            'holidaySeps',
            'holidays',
            'saturdayIsHoliday',
            'followupStatuses'
        ));
    }

    public function runAll(Request $request, PurificationService $purificationService, AuditTrailService $audit): RedirectResponse
    {
        $summary = $purificationService->evaluateAll();

        $audit->log(
            action: 'purification_evaluated_all',
            entityType: 'ClaimPurification',
            description: "Purifikasi ulang dijalankan ({$summary['total']} berkas diperiksa, {$summary['clean']} bersih, {$summary['duplicates']} duplikat, {$summary['incomplete']} tidak lengkap, {$summary['holidays']} SEP hari libur).",
            newValues: $summary,
            request: $request,
        );

        return back()->with('success', "Purifikasi selesai: {$summary['total']} berkas diperiksa ({$summary['clean']} bersih, {$summary['duplicates']} duplikat, {$summary['incomplete']} tidak lengkap, {$summary['holidays']} SEP hari libur).");
    }

    public function updateFollowup(
        Request $request,
        ClaimPurification $purification,
        AuditTrailService $audit
    ): RedirectResponse {
        $validated = $request->validate([
            'followup_status' => ['required', 'in:belum_diperiksa,sedang_diperbaiki,siap_diajukan,ditunda'],
            'verifier_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $old = $purification->followup_status;
        $purification->update([
            'followup_status' => $validated['followup_status'],
            'verifier_notes' => $validated['verifier_notes'] ?? $purification->verifier_notes,
            'verifier_name' => $request->user()?->name,
            'verified_at' => now(),
        ]);

        $audit->log(
            action: 'purification_followup_updated',
            entityType: 'ClaimPurification',
            entityId: $purification->id,
            noSep: $purification->no_sep,
            description: "Status purifikasi SEP {$purification->no_sep} diubah dari {$old} ke {$validated['followup_status']}.",
            oldValues: ['followup_status' => $old],
            newValues: ['followup_status' => $validated['followup_status']],
            request: $request,
        );

        return back()->with('success', "Status tindak lanjut purifikasi SEP {$purification->no_sep} berhasil diperbarui.");
    }

    public function storeHoliday(
        Request $request,
        PurificationService $purificationService,
        AuditTrailService $audit
    ): RedirectResponse {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'in:nasional,cuti_bersama,khusus_rs'],
        ]);

        $holiday = PurificationHoliday::updateOrCreate(
            ['holiday_date' => $validated['holiday_date']],
            ['name' => $validated['name'], 'category' => $validated['category'], 'is_active' => true]
        );

        $purificationService->evaluateAll();

        $audit->log(
            action: 'purification_holiday_saved',
            entityType: 'PurificationHoliday',
            entityId: $holiday->id,
            description: "Hari libur {$holiday->holiday_date->format('Y-m-d')} ({$holiday->name}) disimpan & purifikasi dievaluasi ulang.",
            request: $request,
        );

        return back()->with('success', "Tanggal libur {$holiday->holiday_date->format('d/m/Y')} ({$holiday->name}) ditambahkan dan seluruh SEP telah dievaluasi ulang.");
    }

    public function destroyHoliday(
        Request $request,
        PurificationHoliday $holiday,
        PurificationService $purificationService,
        AuditTrailService $audit
    ): RedirectResponse {
        $label = $holiday->holiday_date->format('Y-m-d').' - '.$holiday->name;
        $holiday->delete();

        $purificationService->evaluateAll();

        $audit->log(
            action: 'purification_holiday_deleted',
            entityType: 'PurificationHoliday',
            description: "Hari libur {$label} dihapus & purifikasi dievaluasi ulang.",
            request: $request,
        );

        return back()->with('success', "Tanggal libur {$label} dihapus dan seluruh SEP telah dievaluasi ulang.");
    }

    public function toggleSaturday(
        Request $request,
        PurificationService $purificationService,
        AuditTrailService $audit
    ): RedirectResponse {
        $newVal = $request->boolean('saturday_holiday') ? '1' : '0';
        SystemSetting::setValue(
            'purification_saturday_holiday',
            $newVal,
            'purification',
            false,
            'Anggap hari Sabtu sebagai hari libur layanan poliklinik pada modul Purifikasi'
        );

        $purificationService->evaluateAll();

        $audit->log(
            action: 'purification_saturday_toggled',
            entityType: 'SystemSetting',
            description: 'Pengaturan hari Sabtu sebagai hari libur diubah ke '.($newVal === '1' ? 'AKTIF' : 'NONAKTIF').'.',
            request: $request,
        );

        return back()->with('success', 'Pengaturan hari Sabtu diperbarui dan seluruh SEP dievaluasi ulang.');
    }

    public function exportExcel(Request $request, AuditTrailService $audit): BinaryFileResponse
    {
        $filters = $request->only(['issue_category', 'purification_status', 'followup_status']);

        $audit->log(
            action: 'purification_report_excel',
            entityType: 'ClaimPurification',
            description: 'Laporan Excel Purifikasi Klaim diunduh.',
            newValues: $filters,
            request: $request,
        );

        return Excel::download(
            new PurificationReportExport($filters),
            'Laporan_Purifikasi_Klaim_BPJS_'.now()->format('Ymd_His').'.xlsx'
        );
    }

    protected function ensureSynced(PurificationService $purificationService): void
    {
        $claimCount = CasemixClaim::count();
        if ($claimCount > 0 && ClaimPurification::count() !== $claimCount) {
            $purificationService->evaluateAll();
        }
    }
}
