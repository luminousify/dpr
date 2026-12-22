<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Operations\MachineService;
use App\Services\Operations\MaterialRunnerInventoryService;
use App\Services\Operations\OperationsAllowlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaterialTransactionController extends Controller
{
    public function __construct(
        private readonly MaterialRunnerInventoryService $service,
        private readonly MachineService $machineService,
    ) {}

    public function index(Request $request): Response
    {
        $dari = (string) ($request->input('tanggal_dari') ?: date('Y-m-d'));
        $sampai = (string) ($request->input('tanggal_sampai') ?: date('Y-m-d'));

        return Inertia::render('material-transaction/index', [
            'aktif' => 'material_transaction',
            'filters' => ['dari' => $dari, 'sampai' => $sampai],
            ...$this->service->listMaterialTransactions($dari, $sampai),
        ]);
    }

    public function daily(Request $request): Response
    {
        $tanggal = (string) ($request->input('tanggal') ?: date('Y-m-d'));

        return Inertia::render('material-transaction/index', [
            'aktif' => 'material_transaction',
            'filters' => ['dari' => $tanggal, 'sampai' => $tanggal],
            'rows' => $this->service->listMaterialByDate($tanggal),
            'machines' => [],
        ]);
    }

    public function form(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        $record = ($table !== null && $where !== null && $id !== null)
            ? $this->service->findMaterialTransaction($table, $where, $id)
            : null;

        return Inertia::render('material-transaction/form', [
            'aktif' => 'material_transaction',
            'action' => $record !== null ? 'Edit' : 'Add',
            'record' => $record,
        ]);
    }

    public function addition(): Response
    {
        return Inertia::render('material-transaction/form', [
            'aktif' => 'material_transaction',
            'action' => 'Addition Supply Material',
            'record' => null,
        ]);
    }

    public function add(Request $request, string $table, string $redirect): RedirectResponse
    {
        if (! $this->service->storeMaterialTransaction($table, $request->all())) {
            abort(404);
        }

        return redirect(OperationsAllowlist::resolveRedirect('c_material_transaction', $redirect))
            ->with('success', 'Transaksi material berhasil disimpan.');
    }

    public function edit(Request $request, string $table, string $redirect): RedirectResponse
    {
        $id = (string) $request->input('id', '');
        $where = (string) $request->input('where', 'id');

        if (! $this->service->updateMaterialTransaction($table, $where, $id, $request->all())) {
            abort(404);
        }

        return redirect(OperationsAllowlist::resolveRedirect('c_material_transaction', $redirect))
            ->with('success', 'Transaksi material berhasil diperbarui.');
    }

    public function destroy(string $redirect, string $table, string $where, string $id): RedirectResponse
    {
        if (! $this->service->deleteMaterialTransaction($table, $where, $id)) {
            abort(404);
        }

        return redirect(OperationsAllowlist::resolveRedirect('c_material_transaction', $redirect))
            ->with('success', 'Transaksi material berhasil dihapus.');
    }

    public function reportByMachine(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);
        $mesin = (int) ($request->input('mesin') ?: 1);

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'material_transaction',
            'title' => sprintf('Supply Material by Machine MC %d (%04d-%02d)', $mesin, $year, $month),
            'filterUrl' => '/c_material_transaction/report_material_transaction_by_machine',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            ...$this->service->reportByMachine($mesin, $year, $month),
        ]);
    }

    public function reportByPart(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);
        $product = (string) $request->input('product', '');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'material_transaction',
            'title' => sprintf('Supply Material by Part (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_material_transaction/report_material_transaction_by_part',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $product !== '' ? $this->service->reportByPart($product, $year, $month) : [],
        ]);
    }

    public function reportByMaterial(Request $request): Response
    {
        [$year, $month] = $this->parseYearMonth($request);
        $material = (string) $request->input('material', '');

        return Inertia::render('reports/global/table-report', [
            'aktif' => 'material_transaction',
            'title' => sprintf('Supply Material by Material (%04d-%02d)', $year, $month),
            'filterUrl' => '/c_material_transaction/report_material_transaction_by_material',
            'filterMode' => 'month',
            'tahun' => $year,
            'bulan' => $month,
            'rows' => $material !== '' ? $this->service->reportByMaterial($material, $year, $month) : [],
        ]);
    }

    public function autocompleteProduct(Request $request): JsonResponse
    {
        return response()->json($this->service->autocompleteProductOrMaterial((string) $request->query('term', ''), null));
    }

    public function autocompleteMaterial(Request $request): JsonResponse
    {
        return response()->json($this->service->autocompleteProductOrMaterial((string) $request->query('term', ''), 'Material'));
    }

    public function tonaseMachine(Request $request): JsonResponse
    {
        $term = (string) ($request->query('searchTerm') ?? $request->input('searchTerm', ''));

        return response()->json($this->machineService->searchTonaseOptions($term));
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function parseYearMonth(Request $request): array
    {
        $raw = (string) ($request->input('tahun') ?: date('Y-m'));
        $year = (int) substr($raw, 0, 4);
        $month = (int) substr($raw, 5, 2);

        return [
            $year >= 2000 ? $year : (int) date('Y'),
            ($month >= 1 && $month <= 12) ? $month : (int) date('m'),
        ];
    }
}
