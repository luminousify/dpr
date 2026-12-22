<?php

namespace App\Http\Controllers\Dpr;

use App\Http\Controllers\Controller;
use App\Services\Dpr\DprService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DprDetailController extends Controller
{
    public function __construct(
        private readonly DprService $service,
    ) {}

    public function addNg(Request $request): JsonResponse
    {
        $id = $this->service->addDetailRow($request->all(), 'NG');

        return response()->json(['status' => 'ok', 'id_dl' => $id]);
    }

    public function addLt(Request $request): JsonResponse
    {
        $id = $this->service->addDetailRow($request->all(), 'LT');

        return response()->json(['status' => 'ok', 'id_dl' => $id]);
    }

    public function loadNg(string $idProduction): JsonResponse
    {
        return response()->json($this->service->loadDetailRows($idProduction, 'NG'));
    }

    public function loadLt(string $idProduction): JsonResponse
    {
        return response()->json($this->service->loadDetailRows($idProduction, 'LT'));
    }

    public function destroy(int $idDl, string $idProduction, string $type): RedirectResponse
    {
        $total = $this->service->deleteDetailRow($idDl, $idProduction, $type);
        if ($total === null) {
            abort(404);
        }

        return redirect('/c_new/edit_production_reporting_op/'.$idProduction)
            ->with('success', 'Data berhasil dihapus!');
    }
}
