<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\Operations\MachineService;
use App\Services\Operations\OperationsAllowlist;
use App\Services\Operations\ProductionPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProductionPlanController extends Controller
{
    public function __construct(
        private readonly ProductionPlanService $service,
        private readonly MachineService $machineService,
    ) {}

    public function index(Request $request): Response
    {
        $tanggal = (string) ($request->input('tanggal') ?: date('Y-m-d'));

        return Inertia::render('production-plan/index', [
            'aktif' => 'production_plan',
            'tanggal' => $tanggal,
            'rows' => $this->service->listByDate($tanggal),
        ]);
    }

    public function form(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        $record = ($table !== null && $where !== null && $id !== null)
            ? $this->service->findForEdit($table, $where, $id)
            : null;

        return Inertia::render('production-plan/form', [
            'aktif' => 'production_plan',
            'action' => $record !== null ? 'Edit' : 'Add',
            'record' => $record,
        ]);
    }

    public function add(Request $request, string $table, string $redirect): RedirectResponse
    {
        $target = OperationsAllowlist::resolveRedirect('c_production_plan', $redirect);
        if ($target === null || ! $this->service->store($table, $request->all())) {
            abort(404);
        }

        return redirect($target)
            ->with('success', 'Production plan berhasil disimpan.');
    }

    public function edit(Request $request, string $table, string $redirect): RedirectResponse
    {
        $target = OperationsAllowlist::resolveRedirect('c_production_plan', $redirect);
        $id = (string) $request->input('id', '');
        $where = (string) $request->input('where', 'id');

        if ($target === null || ! $this->service->update($table, $where, $id, $request->all())) {
            abort(404);
        }

        return redirect($target)
            ->with('success', 'Production plan berhasil diperbarui.');
    }

    public function destroy(string $redirect, string $table, string $where, string $id): RedirectResponse
    {
        $target = OperationsAllowlist::resolveRedirect('c_production_plan', $redirect);
        if ($target === null || ! $this->service->delete($table, $where, $id)) {
            abort(404);
        }

        return redirect($target)
            ->with('success', 'Production plan berhasil dihapus.');
    }

    public function importExcel(Request $request): RedirectResponse
    {
        return $this->handleWorkbookImport($request, 4, null);
    }

    public function importExcelCoba(Request $request, string $tanggal): RedirectResponse
    {
        return $this->handleWorkbookImport($request, 10, $tanggal);
    }

    public function autocompleteProduct(Request $request): JsonResponse
    {
        return response()->json($this->service->autocompleteProduct((string) $request->query('term', '')));
    }

    public function autocompleteMachine(Request $request): JsonResponse
    {
        return response()->json($this->service->autocompleteMachine((string) $request->query('term', '')));
    }

    public function tonaseMachine(Request $request): JsonResponse
    {
        $term = (string) ($request->query('searchTerm') ?? $request->input('searchTerm', ''));

        return response()->json($this->machineService->searchTonaseOptions($term));
    }

    private function handleWorkbookImport(Request $request, int $startRow, ?string $deleteDate): RedirectResponse
    {
        $file = $request->file('file');
        if ($file === null || ! $file->isValid()) {
            return redirect('/c_production_plan/production_plan')->with('error', 'Import file gagal, coba lagi.');
        }

        /** @var AdminUser $user */
        $user = Auth::guard('admin')->user();
        $count = $this->service->importWorkbook(
            $file->getRealPath(),
            $startRow,
            (string) $user->divisi,
            $deleteDate,
        );

        return redirect('/c_production_plan/production_plan')
            ->with('success', "Import file excel berhasil ({$count} baris)!");
    }
}
