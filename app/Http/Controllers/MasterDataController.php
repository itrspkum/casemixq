<?php

namespace App\Http\Controllers;

use App\Models\CodingReference;
use App\Models\ParserProfile;
use App\Models\Role;
use App\Models\TariffReference;
use App\Models\User;
use App\Services\Casemix\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->string('tab', 'coding')->toString();
        $codingRefs = CodingReference::orderBy('code_system')->orderBy('code')->paginate(20, ['*'], 'coding_page')->withQueryString();
        $tariffRefs = TariffReference::orderBy('inacbg_code')->orderBy('severity_level')->paginate(20, ['*'], 'tariff_page')->withQueryString();
        $parserProfiles = ParserProfile::orderBy('name')->get();
        $users = User::with('role')->orderBy('name')->get();
        $roles = Role::orderBy('name')->get();

        return view('master.index', compact('tab', 'codingRefs', 'tariffRefs', 'parserProfiles', 'users', 'roles'));
    }

    public function storeCoding(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code_system' => ['required', 'in:ICD10,ICD9CM,INACBG'],
            'code' => ['required', 'string', 'max:30'],
            'description_id' => ['required', 'string', 'max:255'],
            'chapter' => ['nullable', 'string', 'max:100'],
            'is_cc' => ['nullable', 'boolean'],
            'is_mcc' => ['nullable', 'boolean'],
            'pending_risk_notes' => ['nullable', 'string'],
        ]);

        CodingReference::updateOrCreate(
            ['code_system' => $validated['code_system'], 'code' => strtoupper(trim($validated['code']))],
            [
                'description_id' => $validated['description_id'],
                'chapter' => $validated['chapter'] ?? null,
                'is_cc' => $request->boolean('is_cc'),
                'is_mcc' => $request->boolean('is_mcc'),
                'pending_risk_notes' => $validated['pending_risk_notes'] ?? null,
                'is_active' => true,
            ]
        );

        return redirect()->route('master.index', ['tab' => 'coding'])->with('success', 'Referensi kode berhasil disimpan.');
    }

    public function storeTariff(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'inacbg_code' => ['required', 'string', 'max:30'],
            'description' => ['required', 'string', 'max:255'],
            'service_type' => ['required', 'in:RI,RJ'],
            'kelas_rawat' => ['required', 'string', 'max:10'],
            'severity_level' => ['required', 'integer', 'min:0', 'max:3'],
            'tariff_amount' => ['required', 'numeric', 'min:0'],
        ]);

        TariffReference::updateOrCreate(
            [
                'inacbg_code' => strtoupper(trim($validated['inacbg_code'])),
                'service_type' => $validated['service_type'],
                'hospital_class' => 'C',
                'regional' => 1,
                'kelas_rawat' => $validated['kelas_rawat'],
                'severity_level' => (int) $validated['severity_level'],
            ],
            [
                'description' => $validated['description'],
                'tariff_amount' => $validated['tariff_amount'],
                'effective_year' => 2024,
                'source_regulation' => 'Input Master Casemix',
                'is_active' => true,
            ]
        );

        return redirect()->route('master.index', ['tab' => 'tariff'])->with('success', 'Referensi tarif INA-CBG berhasil disimpan.');
    }

    public function storeUser(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:users,name'],
            'password' => ['required', 'string', 'min:4', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'role_id' => ['nullable', 'exists:roles,id'],
            'unit_kerja' => ['nullable', 'string', 'max:100'],
            'nip' => ['nullable', 'string', 'max:40'],
        ]);

        $email = filled($validated['email'] ?? null)
            ? trim((string) $validated['email'])
            : $this->generateUniqueInternalEmail($validated['name']);

        $roleId = ($validated['role_id'] ?? null)
            ?: Role::where('name', 'casemix')->value('id')
            ?: Role::value('id');

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => $email,
            'role_id' => $roleId,
            'unit_kerja' => ! empty($validated['unit_kerja']) ? $validated['unit_kerja'] : 'Unit Casemix RS PKU Muhammadiyah Pamotan',
            'nip' => $validated['nip'] ?? null,
            'is_active' => true,
            'password' => Hash::make($validated['password']),
        ]);

        $audit->log(
            action: 'master_user_created',
            entityType: 'User',
            entityId: $user->id,
            description: "Master Data User login '{$user->name}' ditambahkan.",
            request: $request,
        );

        return redirect()->route('master.index', ['tab' => 'users'])
            ->with('success', "User '{$user->name}' berhasil ditambahkan ke Master Data User dan siap digunakan untuk login.");
    }

    public function updateUser(Request $request, User $user, AuditTrailService $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('users', 'name')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:4', 'max:100'],
            'role_id' => ['nullable', 'exists:roles,id'],
            'unit_kerja' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $updateData = [
            'name' => trim($validated['name']),
            'role_id' => $validated['role_id'] ?? $user->role_id,
            'unit_kerja' => $validated['unit_kerja'] ?? $user->unit_kerja,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $user->is_active,
        ];

        if (filled($validated['password'] ?? null)) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $oldName = $user->name;
        $user->update($updateData);

        $audit->log(
            action: 'master_user_updated',
            entityType: 'User',
            entityId: $user->id,
            description: "Master Data User '{$oldName}' diperbarui menjadi '{$user->name}'".(filled($validated['password'] ?? null) ? ' (password diperbarui).' : '.'),
            request: $request,
        );

        return redirect()->route('master.index', ['tab' => 'users'])
            ->with('success', "Data login user '{$user->name}' berhasil diperbarui.");
    }

    public function destroyUser(Request $request, User $user, AuditTrailService $audit): RedirectResponse
    {
        if ((int) $request->user()->id === (int) $user->id) {
            return redirect()->route('master.index', ['tab' => 'users'])
                ->withErrors(['user' => 'Akun yang sedang dipakai login tidak dapat dihapus.']);
        }

        $name = $user->name;
        $user->delete();

        $audit->log(
            action: 'master_user_deleted',
            entityType: 'User',
            description: "Master Data User '{$name}' dihapus.",
            request: $request,
        );

        return redirect()->route('master.index', ['tab' => 'users'])
            ->with('success', "User '{$name}' berhasil dihapus dari Master Data User.");
    }

    protected function generateUniqueInternalEmail(string $name): string
    {
        $base = Str::slug($name, '.');
        if ($base === '') {
            $base = 'user';
        }
        $candidate = $base.'@rspkupamotan.local';
        $counter = 1;
        while (User::where('email', $candidate)->exists()) {
            $counter++;
            $candidate = $base.$counter.'@rspkupamotan.local';
        }

        return $candidate;
    }
}
