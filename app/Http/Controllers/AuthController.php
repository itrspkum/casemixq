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
    public function showLogin()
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

            $audit->log('user_login', 'User', $user->id, null, "Login berhasil oleh {$user->name} (Role: {optional($user->role)->display_name}).", null, null, $user->id, $request);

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
            $audit->log('user_logout', 'User', $user->id, null, "Logout oleh {$user->name}.", null, null, $user->id, $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
