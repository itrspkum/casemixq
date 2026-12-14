<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Casemix\AuditTrailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $loginInput = trim((string) ($request->input('login') ?? $request->input('email') ?? ''));
        $request->merge(['login' => $loginInput]);

        $validated = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $lowerLogin = mb_strtolower($validated['login']);
        $user = User::with('role')
            ->whereRaw('LOWER(email) = ?', [$lowerLogin])
            ->orWhereRaw('LOWER(name) = ?', [$lowerLogin])
            ->first();

        if ($user && Hash::check($validated['password'], $user->password)) {
            if (! $user->is_active) {
                return back()->withErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi Administrator.'])->onlyInput('login', 'email');
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();
            $user->update(['last_login_at' => now()]);

            $audit->log(
                action: 'user_login',
                entityType: 'User',
                entityId: $user->id,
                description: "Login berhasil oleh {$user->name} (Role: {$user->role?->display_name}).",
                userId: $user->id,
                request: $request,
            );

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'login' => 'Nama user/email atau kata sandi tidak sesuai.',
        ])->onlyInput('login', 'email');
    }

    public function logout(Request $request, AuditTrailService $audit): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $audit->log(
                action: 'user_logout',
                entityType: 'User',
                entityId: $user->id,
                description: "Logout oleh {$user->name}.",
                userId: $user->id,
                request: $request,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
