<?php

namespace App\Http\Controllers\Sync;

use App\Http\Controllers\Controller;
use App\Services\Sync\SyncQueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SyncQueueController extends Controller
{
    public function __construct(
        private readonly SyncQueueService $syncQueueService,
    ) {}

    public function drain(): JsonResponse
    {
        return response()->json($this->syncQueueService->drainBatch());
    }

    public function duplicateReview(): Response
    {
        return Inertia::render('sync/duplicate-review', [
            'aktif' => 'sync_duplicate_review',
            'rows' => $this->syncQueueService->listDuplicateReviews(),
        ]);
    }

    public function approveDuplicate(int $id): RedirectResponse
    {
        $result = $this->syncQueueService->approveDuplicate($id);

        return redirect('/c_sync/duplicate_review')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function rejectDuplicate(int $id): RedirectResponse
    {
        $result = $this->syncQueueService->rejectDuplicate($id);

        return redirect('/c_sync/duplicate_review')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
