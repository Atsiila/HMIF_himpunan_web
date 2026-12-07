<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password salah, atau akun Anda belum memiliki akses.',
            ]);
        }

        if (! $request->user()->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Akun Anda dinonaktifkan. Hubungi Super Admin.',
            ]);
        }

        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();
        audit('login', 'Masuk ke HMIF Management System', $request->user());

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        audit('logout', 'Keluar dari HMIF Management System', $request->user());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.home')->with('success', 'Anda telah keluar.');
    }

    /** Land users on the surface that matches their role. */
    public function dashboard(Request $request): RedirectResponse
    {
        $user = $request->user();

        $managementPermissions = [
            'members.view', 'departments.view', 'programs.view', 'tasks.view',
            'letters.view', 'finance.view', 'events.view', 'meetings.view',
            'inventory.view', 'announcements.manage', 'content.manage', 'settings.manage', 'users.manage',
        ];

        $isManagement = $user->isSuperAdmin() || $user->hasAnyPermission(...$managementPermissions);

        return redirect()->to($isManagement ? route('admin.dashboard') : route('member.dashboard'));
    }
}
