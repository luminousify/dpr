<?php

namespace App\Http\Controllers\Dpr;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\Dpr\DprService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class DprController extends Controller
{
    public function __construct(
        private readonly DprService $service,
    ) {}

    public function index(Request $request): Response
    {
        /** @var AdminUser $user */
        $user = Auth::guard('admin')->user();

        $dari = (string) ($request->input('tanggal_dari') ?: date('Y-m-d'));
        $sampai = (string) ($request->input('tanggal_sampai') ?: date('Y-m-d'));
        $shift = (string) ($request->input('shift') ?: 'All');

        return Inertia::render('dpr/index', [
            'aktif' => 'dpr',
            'filters' => [
                'dari' => $dari,
                'sampai' => $sampai,
                'shift' => $shift,
            ],
            'posisi' => (string) $user->posisi,
            ...$this->service->getListingBundle($dari, $sampai, $shift, $user),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('dpr/create', [
            'aktif' => 'dpr',
            ...$this->service->getCreateFormLookups(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->service->createAdminDpr($request->all());

        return redirect('/c_dpr/dpr')->with('success', 'Data DPR berhasil disimpan!');
    }

    public function show(string $idProduction): Response
    {
        return Inertia::render('dpr/show', [
            'aktif' => 'dpr',
            'idProduction' => $idProduction,
            ...$this->service->getDetailBundle($idProduction),
        ]);
    }

    public function edit(string $idProduction): Response
    {
        return Inertia::render('dpr/edit', [
            'aktif' => 'dpr',
            'idProduction' => $idProduction,
            ...$this->service->getDetailBundle($idProduction),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->service->updateAdminDpr($request->all());

        return redirect('/c_dpr/dpr')->with('success', 'Data DPR berhasil diperbarui!');
    }

    public function destroy(string $idProduction): RedirectResponse
    {
        $this->service->deleteProduction($idProduction);

        return redirect('/c_dpr/dpr')->with('success', 'Data berhasil dihapus!');
    }
}
