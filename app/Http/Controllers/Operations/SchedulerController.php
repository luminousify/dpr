<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Services\Scheduler\TmsBridgeService;
use Illuminate\Http\JsonResponse;

class SchedulerController extends Controller
{
    public function __construct(
        private readonly TmsBridgeService $tmsBridgeService,
    ) {}

    public function ping(): JsonResponse
    {
        return response()->json($this->tmsBridgeService->pingUnsent(null));
    }

    public function sendNotifControllerEdit(int $id): JsonResponse
    {
        return response()->json($this->tmsBridgeService->pingUnsent($id));
    }

    public function pingOri(): JsonResponse
    {
        return response()->json($this->tmsBridgeService->pingControllerOrigin());
    }
}
