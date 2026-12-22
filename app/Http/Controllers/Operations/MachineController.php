<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\Operations\MachineService;
use App\Services\Operator\OperatorDprService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class MachineController extends Controller
{
    public function __construct(
        private readonly MachineService $service,
        private readonly OperatorDprService $operatorDprService,
    ) {}

    public function index(Request $request): Response
    {
        $dari = (string) ($request->input('tanggal_dari') ?: date('Y-m-d'));
        $sampai = (string) ($request->input('tanggal_sampai') ?: date('Y-m-d'));
        $line = (string) ($request->input('line_new') ?: 'All');

        return Inertia::render('machine/index', [
            'aktif' => 'machine',
            'filters' => ['dari' => $dari, 'sampai' => $sampai, 'line' => $line],
            ...$this->service->indexBundle($dari, $sampai, $line),
        ]);
    }

    public function machineUse(Request $request): Response
    {
        $raw = (string) ($request->input('tahun') ?: date('Y-m'));
        $year = (int) substr($raw, 0, 4);
        $month = (int) substr($raw, 5, 2);

        return Inertia::render('machine/machine-use', [
            'aktif' => 'machine_use',
            ...$this->service->machineUseOverview($year, $month),
        ]);
    }

    public function layar(Request $request): Response
    {
        $tanggal = (string) ($request->input('tanggal') ?: date('Y-m-d'));
        $shift = (string) ($request->input('shift') ?: $this->defaultShift());

        return Inertia::render('machine/layar', [
            'aktif' => 'layar',
            ...$this->service->layarOverview($tanggal, $shift),
        ]);
    }

    public function viewDetailLayar(string $tanggal, string $noMesin): Response
    {
        return Inertia::render('machine/layar-detail', [
            'aktif' => 'layar',
            'tanggal' => $tanggal,
            'noMesin' => $noMesin,
            'rows' => $this->service->layarDetail($tanggal, $noMesin),
        ]);
    }

    public function addNew(Request $request): Response
    {
        /** @var AdminUser $user */
        $user = Auth::guard('admin')->user();
        $line = is_string($request->input('line')) ? $request->input('line') : null;

        return Inertia::render('machine/form', [
            'aktif' => 'machine',
            'mode' => 'new',
            ...$this->service->addNewFormData((string) $user->divisi, $line),
        ]);
    }

    public function addFamilyMold(): Response
    {
        return Inertia::render('machine/form', [
            'aktif' => 'machine',
            'mode' => 'family_mold',
            'machines' => [],
            'kanit' => [],
            'line' => 'All',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->service->storeMachineUse($request->all());

        return redirect('/c_machine/index')->with('success', 'Data mesin berhasil disimpan.');
    }

    public function storeFamilyMold(Request $request): RedirectResponse
    {
        $this->service->storeMachineUse($request->all());

        return redirect('/c_machine/index')->with('success', 'Family mold berhasil disimpan.');
    }

    public function storeTotalMp(Request $request): RedirectResponse
    {
        $result = $this->service->storeTotalMp($request->all());
        if (! $result['ok']) {
            return redirect('/c_machine/index')->with('error', $result['error'] ?? 'Tanggal tidak valid.');
        }

        return redirect('/c_machine/index')->with('success', 'Total MP berhasil disimpan.');
    }

    public function copy(Request $request): Response
    {
        /** @var AdminUser $user */
        $user = Auth::guard('admin')->user();

        return Inertia::render('machine/form', [
            'aktif' => 'machine',
            'mode' => 'copy',
            ...$this->service->copyFormData(
                (string) ($request->input('tanggal') ?: date('Y-m-d')),
                (string) $request->input('group', ''),
                (string) $request->input('line', 'All'),
                (string) $user->divisi,
            ),
        ]);
    }

    public function edit(int $id): Response
    {
        return Inertia::render('machine/edit', [
            'aktif' => 'machine',
            'id' => $id,
            'record' => $this->service->findMachineUse($id),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->service->updateMachineUse($id, $request->all());

        return redirect('/c_machine/index')->with('success', 'Data mesin berhasil diperbarui.');
    }

    public function updateMp(Request $request): RedirectResponse
    {
        $id = (int) $request->input('id', 0);
        if ($id > 0) {
            $this->service->updateTotalMp($id, $request->all());
        }

        return redirect('/c_machine/index')->with('success', 'Data MP berhasil diperbarui.');
    }

    public function destroyMachineUse(int $id): RedirectResponse
    {
        $this->service->deleteMachineUse($id);

        return redirect('/c_machine/index')->with('success', 'Data berhasil dihapus!');
    }

    public function destroyTotalMp(int $id): RedirectResponse
    {
        $this->service->deleteTotalMp($id);

        return redirect('/c_machine/index')->with('success', 'Data berhasil dihapus!');
    }

    public function destroyAllowlisted(string $table, string $where, string $id): RedirectResponse
    {
        if (! $this->service->deleteAllowlisted($table, $where, $id)) {
            abort(404);
        }

        return redirect('/c_machine/index')->with('success', 'Data berhasil dihapus!');
    }

    public function cekData(Request $request): JsonResponse
    {
        $count = $this->service->checkDataExists(
            is_string($request->input('tanggal')) ? $request->input('tanggal') : null,
            is_string($request->input('shift')) ? $request->input('shift') : null,
            is_string($request->input('line')) ? $request->input('line') : null,
        );

        return response()->json(['count' => $count]);
    }

    public function autocomplete(Request $request): JsonResponse
    {
        return response()->json($this->service->autocompleteMachineTonase((string) $request->query('term', '')));
    }

    public function tonaseMachine(Request $request): JsonResponse
    {
        $term = (string) ($request->input('searchTerm') ?? $request->query('searchTerm', ''));

        return response()->json($this->service->searchTonaseOptions($term));
    }

    public function bomMachines(Request $request): JsonResponse
    {
        return response()->json($this->operatorDprService->listBomMachines((string) $request->input('id_bom', '')));
    }

    private function defaultShift(): string
    {
        $hour = (int) date('H');
        if ($hour >= 7 && $hour < 15) {
            return '1';
        }
        if ($hour >= 15 && $hour < 23) {
            return '2';
        }

        return '3';
    }
}
