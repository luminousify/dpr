<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\OperatorUser;
use App\Services\Auth\OperatorAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class OperatorPasswordController extends Controller
{
    public function __construct(
        private readonly OperatorAuthService $authService,
    ) {}

    public function edit(): Response
    {
        /** @var OperatorUser $operator */
        $operator = Auth::guard('operator')->user();

        return Inertia::render('operator/change-password', [
            'operator' => [
                'id_operator' => $operator->id_operator,
                'nik' => $operator->nik,
                'nama_operator' => $operator->nama_operator,
                'divisi' => $operator->divisi,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var OperatorUser $operator */
        $operator = Auth::guard('operator')->user();

        $result = $this->authService->changePassword(
            $operator,
            (string) $request->input('password_old', ''),
            (string) $request->input('newPass', ''),
            (string) $request->input('confirmPass', ''),
        );

        return redirect('/login_op/change_password')->with($result['flash_key'], $result['message']);
    }
}
