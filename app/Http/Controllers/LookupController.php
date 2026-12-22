<?php

namespace App\Http\Controllers;

use App\Services\Master\LookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LookupController extends Controller
{
    public function __construct(
        private readonly LookupService $lookupService,
    ) {}

    public function adminLoginDetail(Request $request, string $table, string $where): JsonResponse
    {
        $id = (string) $request->input('id', '');
        $result = $this->lookupService->lookupAdminLoginDivisi($table, $where, $id);

        if (! $result['allowed']) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return response()->json($result['data']);
    }

    public function operatorDetail(Request $request, string $table, string $where): JsonResponse
    {
        $id = (string) $request->input('id', '');
        $isAuthenticated = Auth::guard('operator')->check() || Auth::guard('admin')->check();
        $result = $this->lookupService->lookupOperatorDetail($table, $where, $id, $isAuthenticated);

        if (! $result['allowed']) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return response()->json($result['data']);
    }

    public function machinePlan(Request $request, string $table, string $where): JsonResponse
    {
        $machNo = (string) $request->input('machno', '');
        $result = $this->lookupService->lookupMachinePlan($table, $where, $machNo);

        if (! $result['allowed']) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return response()->json($result['data']);
    }
}
