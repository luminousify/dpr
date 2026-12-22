<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\OperatorAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class OperatorAuthController extends Controller
{
    public function __construct(
        private readonly OperatorAuthService $authService,
    ) {}

    public function create(): Response|RedirectResponse
    {
        if (Auth::guard('operator')->check()) {
            return redirect('/login_op/input');
        }

        return Inertia::render('auth/operator-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $nik = (string) $request->input('nik', '');
        $password = (string) $request->input('password', '');
        $divisi = $request->input('divisi');
        $divisiStr = is_string($divisi) ? $divisi : null;

        if ($nik === '' || $password === '') {
            return redirect('/login_op')->with('gagal', 'Username atau password salah!');
        }

        $result = $this->authService->attempt($nik, $password, $divisiStr, (string) $request->ip());

        if (! $result['ok']) {
            return redirect('/login_op')->with('gagal', $result['error']);
        }

        Auth::guard('operator')->login($result['operator']);
        $request->session()->regenerate();

        return redirect('/login_op/input');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('operator')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login_op');
    }
}
