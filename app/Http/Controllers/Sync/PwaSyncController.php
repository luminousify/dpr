<?php

namespace App\Http\Controllers\Sync;

use App\Http\Controllers\Controller;
use App\Models\OperatorUser;
use App\Services\Sync\PwaReferenceNormalizer;
use App\Services\Sync\SyncQueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PwaSyncController extends Controller
{
    public function __construct(
        private readonly SyncQueueService $syncQueueService,
    ) {}

    public function referenceData(): JsonResponse
    {
        if (! Auth::guard('operator')->check()) {
            return response()->json([
                'kanit' => [],
                'bom' => [],
                'cutting_tools' => [],
            ]);
        }

        return response()->json($this->syncQueueService->buildReferenceData());
    }

    public function sessionPing(): JsonResponse
    {
        $operator = Auth::guard('operator')->user();

        if (! $operator instanceof OperatorUser) {
            return response()->json(['valid' => false]);
        }

        $identity = PwaReferenceNormalizer::normalizeSessionIdentity([
            'id_operator' => $operator->id_operator,
            'nik' => $operator->nik,
            'nama_operator' => $operator->nama_operator,
            'jabatan' => $operator->jabatan,
            'divisi' => $operator->divisi,
            'nama_kanit' => $operator->nama_kanit,
            'status' => 'login',
        ]);

        return response()->json([
            'valid' => true,
            'identity' => $identity,
        ]);
    }

    public function submit(Request $request): JsonResponse
    {
        if (! Auth::guard('operator')->check() && ! Auth::guard('admin')->check()) {
            return response()->json([
                'status' => 'error',
                'error' => 'Not authenticated',
            ], 401);
        }

        $result = $this->syncQueueService->enqueueRawPayload((string) $request->getContent());

        return response()->json($result['body'], $result['http_code']);
    }
}
