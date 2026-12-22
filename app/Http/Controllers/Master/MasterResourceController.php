<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\Master\MasterCatalogService;
use App\Services\Master\MasterCrudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class MasterResourceController extends Controller
{
    public function __construct(
        private readonly MasterCatalogService $catalog,
        private readonly MasterCrudService $crud,
    ) {}

    public function machines(): Response
    {
        return Inertia::render('master/machines/index', [
            'aktif' => 'master',
            ...$this->catalog->listMachines(),
        ]);
    }

    public function machineForm(string $identifikasi, ?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        $record = null;
        if ($identifikasi !== 'no' && $table !== null && $where !== null && $id !== null) {
            try {
                $record = $this->crud->findRecord('c_new', $table, $where, $id);
            } catch (InvalidArgumentException) {
                abort(403);
            }
        }

        return Inertia::render('master/machines/form', [
            'aktif' => 'master',
            'action' => $record === null ? 'Add' : 'Edit',
            'identifikasi' => $identifikasi,
            'table' => $table ?? 't_no_mesin',
            'record' => $record,
            'machine_names' => $this->catalog->listMachineNames(),
        ]);
    }

    public function machineNameForm(string $identifikasi, ?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        $record = null;
        if ($identifikasi !== 'nama' && $table !== null && $where !== null && $id !== null) {
            try {
                $record = $this->crud->findRecord('c_new', $table, $where, $id);
            } catch (InvalidArgumentException) {
                abort(403);
            }
        }

        return Inertia::render('master/machines/form', [
            'aktif' => 'master',
            'action' => $record === null ? 'Add' : 'Edit',
            'identifikasi' => $identifikasi,
            'table' => $table ?? 't_nama_mesin',
            'record' => $record,
            'machine_names' => $this->catalog->listMachineNames(),
        ]);
    }

    public function operators(): Response
    {
        return Inertia::render('master/operators/index', [
            'aktif' => 'master',
            'operators' => $this->catalog->listOperators(),
        ]);
    }

    public function operatorForm(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        return $this->simpleForm('master/operators/form', 't_operator', $table, $where, $id);
    }

    public function defects(): Response
    {
        return Inertia::render('master/defects/index', [
            'aktif' => 'master',
            'defects' => $this->catalog->listDefects(),
            'categories' => $this->catalog->listDefectCategories(),
        ]);
    }

    public function defectForm(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        $record = $this->findOptionalRecord($table, $where, $id);

        return Inertia::render('master/defects/form', [
            'aktif' => 'master',
            'action' => $record === null ? 'Add' : 'Edit',
            'record' => $record,
            'categories' => $this->catalog->listDefectCategories(),
        ]);
    }

    public function addDefectCategory(Request $request): JsonResponse
    {
        $nama = trim((string) $request->input('nama_kategori', ''));
        if ($nama === '') {
            return response()->json(['success' => false, 'message' => 'Category name is required'], 422);
        }

        $ok = $this->catalog->addDefectCategory($nama);

        return response()->json([
            'success' => $ok,
            'message' => $ok ? 'Category added successfully' : 'Failed to add category',
        ]);
    }

    public function deleteDefectCategory(int $id): JsonResponse
    {
        $ok = $this->catalog->deleteDefectCategory($id);

        return response()->json([
            'success' => $ok,
            'message' => $ok ? 'Category deleted successfully' : 'Failed to delete category',
        ]);
    }

    public function listDefectCategories(): JsonResponse
    {
        return response()->json(['categories' => $this->catalog->listDefectCategories()]);
    }

    public function users(): Response
    {
        return Inertia::render('master/simple/index', [
            'aktif' => 'master',
            'resource' => 'users',
            'title' => 'Master User',
            'table' => 'user',
            'primaryKey' => 'id',
            'redirect' => 'master_user',
            'rows' => $this->catalog->listUsers(),
        ]);
    }

    public function userForm(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        return $this->simpleForm('master/simple/form', 'user', $table, $where, $id, [
            'resource' => 'users',
            'title' => 'Master User',
            'redirect' => 'master_user',
        ]);
    }

    public function workDays(): Response
    {
        return Inertia::render('master/simple/index', [
            'aktif' => 'master',
            'resource' => 'work-days',
            'title' => 'Master Work Days',
            'table' => 'year_day',
            'primaryKey' => 'id',
            'redirect' => 'master_work_days',
            'rows' => $this->catalog->listWorkDays(),
        ]);
    }

    public function workDaysForm(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        return $this->simpleForm('master/simple/form', 'year_day', $table, $where, $id, [
            'resource' => 'work-days',
            'title' => 'Master Work Days',
            'redirect' => 'master_work_days',
        ]);
    }

    public function targetProduksi(): Response
    {
        return Inertia::render('master/simple/index', [
            'aktif' => 'master',
            'resource' => 'target-produksi',
            'title' => 'Master Target Produksi',
            'table' => 'target_produksi',
            'primaryKey' => 'id',
            'redirect' => 'master_target_produksi',
            'rows' => $this->catalog->listTargetProduksi(),
        ]);
    }

    public function targetProduksiForm(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        return $this->simpleForm('master/simple/form', 'target_produksi', $table, $where, $id, [
            'resource' => 'target-produksi',
            'title' => 'Master Target Produksi',
            'redirect' => 'master_target_produksi',
        ]);
    }

    public function targetPpm(): Response
    {
        return Inertia::render('master/simple/index', [
            'aktif' => 'master',
            'resource' => 'target-ppm',
            'title' => 'Master Target PPM',
            'table' => 'ppm_target',
            'primaryKey' => 'id',
            'redirect' => 'master_target_ppm',
            'rows' => $this->catalog->listTargetPpm(),
        ]);
    }

    public function targetPpmForm(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        return $this->simpleForm('master/simple/form', 'ppm_target', $table, $where, $id, [
            'resource' => 'target-ppm',
            'title' => 'Master Target PPM',
            'redirect' => 'master_target_ppm',
        ]);
    }

    public function fCostTarget(): Response
    {
        return Inertia::render('master/simple/index', [
            'aktif' => 'master',
            'resource' => 'f-cost',
            'title' => 'Master Target F-Cost',
            'table' => 'f_cost_target',
            'primaryKey' => 'id',
            'redirect' => 'master_f_cost',
            'rows' => $this->catalog->listFCostTarget(),
        ]);
    }

    public function fCostTargetForm(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        return $this->simpleForm('master/simple/form', 'f_cost_target', $table, $where, $id, [
            'resource' => 'f-cost',
            'title' => 'Master Target F-Cost',
            'redirect' => 'master_f_cost',
        ]);
    }

    public function supply(): Response
    {
        return Inertia::render('master/supply/index', [
            'aktif' => 'master',
            'supplies' => $this->catalog->listMasterSupply(),
        ]);
    }

    public function supplyForm(?string $table = null, ?string $where = null, ?string $id = null): Response
    {
        $record = $id !== null ? $this->catalog->getMasterSupply((int) trim(ltrim($id, '/'))) : null;

        return Inertia::render('master/supply/form', [
            'aktif' => 'master',
            'action' => $record === null ? 'Add' : 'Edit',
            'supply' => $record,
        ]);
    }

    public function editSupply(string $id): Response|RedirectResponse
    {
        $cleanId = (int) trim(ltrim($id, '/'));
        $record = $this->catalog->getMasterSupply($cleanId);

        if ($record === null) {
            return redirect('/c_new/master_supply')->with('error', 'Data not found!');
        }

        return Inertia::render('master/supply/form', [
            'aktif' => 'master',
            'action' => 'Edit',
            'supply' => $record,
        ]);
    }

    public function updateSupply(Request $request): RedirectResponse
    {
        $id = (int) $request->input('id');
        $kode = trim((string) $request->input('kode_product', ''));
        $nama = trim((string) $request->input('nama_product', ''));

        if ($kode === '' || $nama === '') {
            return redirect('/c_new/edit_master_supply/'.$id)
                ->with('error', 'Kode Product and Nama Product are required!');
        }

        $this->catalog->updateMasterSupply($id, [
            'kode_product' => $kode,
            'nama_product' => $nama,
            'atas' => $request->input('atas'),
            'bawah' => $request->input('bawah'),
        ]);

        return redirect('/c_new/master_supply')->with('success', 'Data Berhasil Di Update!');
    }

    public function cuttingTools(): Response
    {
        return Inertia::render('master/cutting-tools/index', [
            'aktif' => 'cutting_tools',
            'cutting_tools' => $this->catalog->listCuttingTools(),
        ]);
    }

    public function addCuttingTool(Request $request): RedirectResponse
    {
        $this->catalog->addCuttingTool(
            (string) $request->input('code', ''),
            (string) $request->input('code_group', ''),
        );

        return redirect('/c_new/cutting_tools')->with('tambah', 'Cutting tool added!');
    }

    public function editCuttingTool(int $id): JsonResponse
    {
        $tool = $this->catalog->getCuttingTool($id);
        if ($tool === null) {
            return response()->json(['error' => 'Not found'], 404);
        }

        return response()->json($tool);
    }

    public function updateCuttingTool(Request $request): RedirectResponse
    {
        $this->catalog->updateCuttingTool(
            (int) $request->input('id'),
            (string) $request->input('code', ''),
            (string) $request->input('code_group', ''),
        );

        return redirect('/c_new/cutting_tools')->with('edit', 'Cutting tool updated!');
    }

    public function deleteCuttingTool(int $id): RedirectResponse
    {
        $this->catalog->deleteCuttingTool($id);

        return redirect('/c_new/cutting_tools')->with('hapus', 'Cutting tool deleted!');
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function simpleForm(
        string $component,
        string $defaultTable,
        ?string $table,
        ?string $where,
        ?string $id,
        array $extra = [],
    ): Response {
        $record = $this->findOptionalRecord($table, $where, $id);

        return Inertia::render($component, [
            'aktif' => 'master',
            'action' => $record === null ? 'Add' : 'Edit',
            'table' => $table ?? $defaultTable,
            'record' => $record,
            ...$extra,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findOptionalRecord(?string $table, ?string $where, ?string $id): ?array
    {
        if ($id === null || $table === null || $where === null) {
            return null;
        }

        try {
            return $this->crud->findRecord('c_new', $table, $where, $id);
        } catch (InvalidArgumentException) {
            abort(403);
        }
    }
}
