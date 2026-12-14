<?php

namespace App\Http\Controllers;

use App\Models\ClaimAuditLog;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Casemix\AiEngineService;
use App\Services\Casemix\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(AiEngineService $aiEngine): View
    {
        $aiStatus = $aiEngine->getStatus();
        $settings = [
            'hospital_name' => SystemSetting::getValue('hospital_name', 'RSUD Harapan Nusantara'),
            'hospital_code' => SystemSetting::getValue('hospital_code', '3171001'),
            'hospital_class' => SystemSetting::getValue('hospital_class', 'C'),
            'hospital_regional' => SystemSetting::getValue('hospital_regional', '1'),
            'ai_mode' => SystemSetting::getValue('ai_mode', 'hybrid_local'),
            'ollama_endpoint' => SystemSetting::getValue('ollama_endpoint', 'http://127.0.0.1:11434'),
            'ollama_model' => SystemSetting::getValue('ollama_model', 'llama3.1:8b'),
            'external_ai_enabled' => SystemSetting::getValue('external_ai_enabled', '0'),
            'external_ai_endpoint' => SystemSetting::getValue('external_ai_endpoint', ''),
            'external_ai_model' => SystemSetting::getValue('external_ai_model', 'gpt-4o-mini'),
            'anonymize_before_external_ai' => SystemSetting::getValue('anonymize_before_external_ai', '1'),
        ];

        $users = User::with('role')->orderBy('name')->get();
        $roles = Role::orderBy('name')->get();
        $auditLogs = ClaimAuditLog::with('user')->latest()->limit(30)->get();

        $backupFiles = collect(Storage::disk('local')->files('backups'))
            ->map(fn ($f) => ['name' => basename($f), 'size' => Storage::disk('local')->size($f), 'path' => $f])
            ->reverse()
            ->values();

        return view('settings.index', compact('aiStatus', 'settings', 'users', 'roles', 'auditLogs', 'backupFiles'));
    }

    public function updateSettings(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'hospital_name' => ['required', 'string', 'max:150'],
            'hospital_code' => ['required', 'string', 'max:40'],
            'hospital_class' => ['required', 'in:A,B,C,D'],
            'hospital_regional' => ['required', 'integer', 'min:1', 'max:5'],
            'ai_mode' => ['required', 'in:rule_based,ollama,hybrid_local,external_api'],
            'ollama_endpoint' => ['required', 'url'],
            'ollama_model' => ['required', 'string', 'max:80'],
            'external_ai_endpoint' => ['nullable', 'string', 'max:255'],
            'external_ai_model' => ['nullable', 'string', 'max:80'],
            'external_ai_api_key' => ['nullable', 'string', 'max:255'],
        ]);

        foreach (['hospital_name', 'hospital_code', 'hospital_class', 'hospital_regional'] as $k) {
            SystemSetting::setValue($k, $validated[$k], 'hospital');
        }
        foreach (['ai_mode', 'ollama_endpoint', 'ollama_model', 'external_ai_endpoint', 'external_ai_model'] as $k) {
            SystemSetting::setValue($k, $validated[$k] ?? '', 'ai');
        }

        SystemSetting::setValue('external_ai_enabled', $request->boolean('external_ai_enabled') ? '1' : '0', 'ai');
        SystemSetting::setValue('anonymize_before_external_ai', $request->boolean('anonymize_before_external_ai') ? '1' : '0', 'security');

        if (filled($validated['external_ai_api_key'] ?? null)) {
            SystemSetting::setValue('external_ai_api_key', $validated['external_ai_api_key'], 'ai', true);
        }

        $audit->log(
            action: 'system_settings_updated',
            entityType: 'SystemSetting',
            description: 'Pengaturan Rumah Sakit, AI Engine & Keamanan diperbarui.',
            request: $request,
        );

        return back()->with('success', 'Pengaturan sistem dan AI Engine berhasil disimpan.');
    }

    public function storeUser(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'nip' => ['nullable', 'string', 'max:40'],
            'unit_kerja' => ['nullable', 'string', 'max:100'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nip' => $validated['nip'] ?? null,
            'unit_kerja' => $validated['unit_kerja'] ?? null,
            'role_id' => $validated['role_id'],
            'is_active' => true,
            'password' => Hash::make($validated['password']),
        ]);

        $audit->log(
            action: 'user_created',
            entityType: 'User',
            entityId: $user->id,
            description: "Pengguna baru {$user->name} ({$user->email}) ditambahkan.",
            request: $request,
        );

        return back()->with('success', 'Pengguna baru berhasil ditambahkan.');
    }

    public function backupDatabase(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $timestamp = now()->format('Ymd_His');
        $filename = "backups/casemix_backup_{$timestamp}.json";

        // Safe cross-platform JSON snapshot backup in private storage
        $snapshot = [
            'generated_at' => now()->toIso8601String(),
            'database' => config('database.connections.mysql.database'),
            'counts' => [
                'imports' => \App\Models\CasemixImport::count(),
                'claims' => \App\Models\CasemixClaim::count(),
                'recommendations' => \App\Models\ClaimRecommendation::count(),
                'action_plans' => \App\Models\ClaimActionPlan::count(),
            ],
            'parser_profiles' => \App\Models\ParserProfile::all()->toArray(),
            'action_plans' => \App\Models\ClaimActionPlan::all()->toArray(),
            'system_settings' => SystemSetting::where('is_encrypted', false)->get()->toArray(),
        ];

        Storage::disk('local')->put($filename, json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $audit->log(
            action: 'database_backup_created',
            entityType: 'Backup',
            description: "Backup snapshot dibuat di penyimpanan privat: {$filename}.",
            request: $request,
        );

        return back()->with('success', "Backup privat berhasil dibuat: {$filename}");
    }
}
