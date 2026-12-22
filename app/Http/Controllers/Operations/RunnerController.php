<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\MaterialRunnerInventoryService;
use App\Services\Operations\OperationsAllowlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RunnerController extends Controller
{
    public function __construct(
        private readonly MaterialRunnerInventoryService $service,
    ) {}

    public function index(Request $request): Response
    {
        $tanggal = (string) ($request->input('tanggal') ?: date('Y-m-d'));

        return Inertia::render('runner/index', [
            'aktif' => 'runner',
            'tanggal' => $tanggal,
            'rows' => $this->service->listRunnerByDate($tanggal),
        ]);
    }

    public function supplyMaterial(Request $request): Response
    {
        $tanggal = (string) ($request->input('tanggal') ?: date('Y-m-d'));

        return Inertia::render('material-transaction/index', [
            'aktif' => 'runner',
            'filters' => ['dari' => $tanggal, 'sampai' => $tanggal],
            'rows' => $this->service->listMaterialByDate($tanggal),
            'machines' => [],
        ]);
    }

    public function supplyMaterialForm(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        $record = ($table !== null && $where !== null && $id !== null)
            ? $this->service->findMaterialTransaction($table, $where, $id)
            : null;

        return Inertia::render('material-transaction/form', [
            'aktif' => 'runner',
            'action' => $record !== null ? 'Edit' : 'Add',
            'record' => $record,
        ]);
    }

    public function editRunner(string $tanggal, string $kodeProduct, ?string $noMesin = null): Response
    {
        return Inertia::render('runner/edit', [
            'aktif' => 'runner',
            'tanggal' => $tanggal,
            'kodeProduct' => rawurldecode($kodeProduct),
            'noMesin' => $noMesin ?? '',
            'rows' => $this->service->listRunnerForEdit($tanggal, $kodeProduct, $noMesin),
        ]);
    }

    public function updateRunner(Request $request): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        $tanggal = (string) $request->input('tanggal', date('Y-m-d'));
        $kodeProduct = (string) $request->input('kode_product', '');

        if ($id > 0) {
            $this->service->updateRunnerProduction(
                $id,
                (float) $request->input('loss_purge', 0),
                (float) $request->input('runner', 0),
            );
        }

        return redirect('/c_runner/edit_runner/'.rawurlencode($tanggal).'/'.rawurlencode($kodeProduct))
            ->with('success', 'Data runner berhasil diperbarui.');
    }

    public function edit(Request $request, string $table, string $redirect): RedirectResponse
    {
        $target = OperationsAllowlist::resolveRedirect('c_runner', $redirect);
        $id = (string) $request->input('id', '');
        $where = (string) $request->input('where', 'id');

        if ($target === null || ! $this->service->updateMaterialTransaction($table, $where, $id, $request->all())) {
            abort(404);
        }

        return redirect($target)
            ->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(string $redirect, string $table, string $where, string $id): RedirectResponse
    {
        $target = OperationsAllowlist::resolveRedirect('c_runner', $redirect);
        if ($target === null || ! $this->service->deleteMaterialTransaction($table, $where, $id)) {
            abort(404);
        }

        return redirect($target)
            ->with('success', 'Data berhasil dihapus.');
    }
}
