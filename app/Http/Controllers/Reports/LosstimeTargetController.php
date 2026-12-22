<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\Reports\LosstimeTargetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LosstimeTargetController extends Controller
{
    public function __construct(
        private readonly LosstimeTargetService $service,
    ) {}

    public function create(Request $request): JsonResponse
    {
        /** @var AdminUser|null $user */
        $user = Auth::guard('admin')->user();

        return response()->json($this->service->create(
            (int) $request->input('tahun', 0),
            (int) $request->input('bulan', 0),
            (string) $request->input('bagian', ''),
            (float) $request->input('target_percent', -1),
            $user !== null ? (string) $user->user_name : null,
        ));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        /** @var AdminUser|null $user */
        $user = Auth::guard('admin')->user();

        return response()->json($this->service->update(
            $id,
            (float) $request->input('target_percent', -1),
            $user !== null ? (string) $user->user_name : null,
        ));
    }

    public function destroy(int $id): JsonResponse
    {
        return response()->json([
            'success' => $this->service->delete($id),
        ]);
    }

    public function autoCopy(Request $request): JsonResponse
    {
        /** @var AdminUser|null $user */
        $user = Auth::guard('admin')->user();

        return response()->json($this->service->autoCopyFromPreviousMonth(
            (int) $request->input('tahun', 0),
            (int) $request->input('bulan', 0),
            $user !== null ? (string) $user->user_name : 'system_auto_copy',
        ));
    }

    public function copyNext(Request $request): JsonResponse
    {
        /** @var AdminUser|null $user */
        $user = Auth::guard('admin')->user();

        return response()->json($this->service->copyToNextMonths(
            (int) $request->input('tahun', 0),
            (int) $request->input('bulan', 0),
            (int) $request->input('months_count', 1),
            $user !== null ? (string) $user->user_name : 'system_copy',
        ));
    }

    public function monthStatus(Request $request): JsonResponse
    {
        $tahun = (int) $request->input('tahun', 0);
        $bulan = (int) $request->input('bulan', 0);

        if ($tahun <= 0 || $bulan < 1 || $bulan > 12) {
            return response()->json(['success' => false, 'message' => 'Invalid year or month']);
        }

        return response()->json([
            'success' => true,
            'status' => $this->service->getMonthStatus($tahun, $bulan),
        ]);
    }
}
