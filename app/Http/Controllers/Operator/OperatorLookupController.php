<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Services\Operator\OperatorDprService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperatorLookupController extends Controller
{
    public function __construct(
        private readonly OperatorDprService $service,
    ) {}

    public function bom(Request $request): JsonResponse
    {
        $term = (string) $request->query('term', '');

        return response()->json($this->service->autocompleteBom($term));
    }

    public function bomMachines(Request $request): JsonResponse
    {
        $idBom = (string) $request->input('id_bom', '');

        return response()->json($this->service->listBomMachines($idBom));
    }

    public function release(Request $request): JsonResponse
    {
        $idBom = (string) $request->input('id_bom', '');

        return response()->json($this->service->listBomReleaseItems($idBom));
    }

    public function releaseItems(string $id): JsonResponse
    {
        return response()->json($this->service->listBomReleaseItems($id));
    }

    public function releaseItemsEdit(string $id): JsonResponse
    {
        return response()->json($this->service->listBomReleaseItems($id));
    }

    public function defect(Request $request): JsonResponse
    {
        $term = (string) $request->query('term', '');

        return response()->json($this->service->autocompleteDefectOrLosstime($term, 'NG'));
    }

    public function losstime(Request $request): JsonResponse
    {
        $term = (string) $request->query('term', '');

        return response()->json($this->service->autocompleteDefectOrLosstime($term, 'LT'));
    }

    public function cuttingTools(Request $request): JsonResponse
    {
        $term = $request->query('term');
        $termStr = is_string($term) ? $term : null;

        return response()->json($this->service->autocompleteCuttingTools($termStr));
    }

    public function prodPlan(Request $request): JsonResponse
    {
        $date = (string) ($request->input('date') ?: date('Y-m-d'));

        return response()->json($this->service->checkProductionPlan($date));
    }
}
