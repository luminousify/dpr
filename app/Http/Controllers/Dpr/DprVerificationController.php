<?php

namespace App\Http\Controllers\Dpr;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\Dpr\DprVerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DprVerificationController extends Controller
{
    public function __construct(
        private readonly DprVerificationService $service,
    ) {}

    public function verifyKanit(int $id): RedirectResponse
    {
        $this->service->verifyKanit($id);

        return redirect('/c_dpr/dpr')->with('success', 'Verifikasi Kanit berhasil.');
    }

    public function indexKasi(Request $request): Response
    {
        /** @var AdminUser $user */
        $user = Auth::guard('admin')->user();

        $dari = (string) ($request->input('tanggal_dari') ?: date('Y-m-d'));
        $sampai = (string) ($request->input('tanggal_sampai') ?: date('Y-m-d'));
        $shift = (string) ($request->input('shift') ?: 'All');

        return Inertia::render('dpr/verifikasi-kasi', [
            'aktif' => 'dpr',
            'filters' => [
                'dari' => $dari,
                'sampai' => $sampai,
                'shift' => $shift,
            ],
            'posisi' => (string) $user->posisi,
            'rows' => $this->service->listVerifKasi($dari, $sampai, $shift),
        ]);
    }

    public function verifyKasi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'string'],
            'shift' => ['required', 'string'],
            'pic_kasi' => ['nullable', 'string'],
        ]);

        /** @var AdminUser $user */
        $user = Auth::guard('admin')->user();
        $picKasi = trim((string) ($validated['pic_kasi'] ?? $user->nama_actor));

        $this->service->verifyKasi(
            (string) $validated['tanggal'],
            (string) $validated['shift'],
            $picKasi,
        );

        return redirect('/c_dpr/dpr')->with('success', 'Verifikasi Kasi berhasil.');
    }
}
