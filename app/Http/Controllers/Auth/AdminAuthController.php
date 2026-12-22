<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\AdminAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AdminAuthController extends Controller
{
    public function __construct(
        private readonly AdminAuthService $authService,
    ) {}

    public function create(): Response|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect('/c_new/home');
        }

        return Inertia::render('auth/admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $userName = (string) ($request->input('user') ?? $request->input('username') ?? '');
        $password = (string) ($request->input('pass') ?? $request->input('password') ?? '');
        $divisi = $request->input('divisi');
        $divisiStr = is_string($divisi) ? $divisi : null;

        if ($userName === '' || $password === '') {
            return redirect('/login_control')->with('error', 'Username dan password wajib diisi.');
        }

        $result = $this->authService->attempt($userName, $password, $divisiStr, (string) $request->ip());

        if (! $result['ok']) {
            return redirect('/login_control')->with('error', $result['error']);
        }

        Auth::guard('admin')->login($result['user']);
        $request->session()->regenerate();

        return redirect('/c_new/home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login_control');
    }
}
