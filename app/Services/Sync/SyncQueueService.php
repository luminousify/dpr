<?php

namespace App\Services\Sync;

use App\Repositories\OperatorRepository;
use App\Repositories\SyncQueueRepository;
use Throwable;

class SyncQueueService
{
    public function __construct(
        private readonly SyncQueueRepository $queueRepository,
        private readonly OperatorRepository $operatorRepository,
    ) {}

    /**
     * @return array{kanit: list<string>, bom: list<array<string, string|null>>, cutting_tools: list<array{id: mixed, code: string, label: string, value: string}>}
     */
    public function buildReferenceData(): array
    {
        return [
            'kanit' => PwaReferenceNormalizer::normalizeKanitList($this->operatorRepository->listKanitOperators()),
            'bom' => PwaReferenceNormalizer::normalizeBomList($this->operatorRepository->listAllBomForCache()),
            'cutting_tools' => PwaReferenceNormalizer::normalizeCuttingTools($this->operatorRepository->searchCuttingTools(null)),
        ];
    }

    /**
     * @return array{http_code: int, body: array<string, mixed>}
     */
    public function enqueueRawPayload(string $rawBody): array
    {
        $parsed = SyncPayloadHelper::parseAndValidatePayload($rawBody);
        if (! $parsed['ok']) {
            return [
                'http_code' => $parsed['http_code'],
                'body' => ['status' => 'error', 'error' => $parsed['error']],
            ];
        }

        $row = SyncPayloadHelper::buildQueueRow($parsed['payload']);
        $result = $this->queueRepository->enqueue($row);

        if ($result === 'failed') {
            return [
                'http_code' => 500,
                'body' => ['status' => 'error', 'error' => 'Failed to enqueue'],
            ];
        }

        return [
            'http_code' => 200,
            'body' => [
                'status' => 'queued',
                'id_production' => $row['id_production'],
            ],
        ];
    }

    /**
     * @return array{status: string, processed: int, summary: array{claimed: int, done: int, duplicate: int, error: int, skipped: int}}
     */
    public function drainBatch(?int $limit = null): array
    {
        $batchLimit = $limit ?? (int) config('dpr.sync_drain_limit', 50);
        $rows = $this->queueRepository->fetchPending($batchLimit);

        $summary = [
            'claimed' => 0,
            'done' => 0,
            'duplicate' => 0,
            'error' => 0,
            'skipped' => 0,
        ];

        foreach ($rows as $row) {
            $queueId = isset($row['id']) && is_numeric($row['id']) ? (int) $row['id'] : 0;
            if (! $this->queueRepository->tryClaim($queueId)) {
                $summary['skipped']++;

                continue;
            }

            $summary['claimed']++;
            $outcome = $this->processOne($row);
            $summary[$outcome['counter_key']]++;

            $this->queueRepository->updateStatus($queueId, $outcome['status'], $outcome['error']);
        }

        return [
            'status' => 'ok',
            'processed' => $summary['claimed'],
            'summary' => $summary,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listDuplicateReviews(): array
    {
        $rows = $this->queueRepository->fetchDuplicateReview();
        $decorated = [];

        foreach ($rows as $row) {
            $rawPayload = is_string($row['payload'] ?? null) ? $row['payload'] : '';
            $decoded = json_decode($rawPayload, true);
            $norm = SyncDrainHelper::normalizePayload(is_array($decoded) ? $decoded : []);
            $u = ($norm['ok'] && $norm['users'] !== []) ? $norm['users'][0] : [];

            $row['summary'] = [
                'tanggal' => (string) ($u['tanggal'] ?? ''),
                'mesin' => (string) ($u['mesin'] ?? ''),
                'shift' => (string) ($u['shift'] ?? ''),
                'id_bom' => (string) ($u['id_bom'] ?? ''),
                'operator' => (string) ($u['operator'] ?? ''),
                'qty_ok' => (string) ($u['qty_ok'] ?? ''),
                'qty_ng' => (string) ($u['qty_ng'] ?? ''),
            ];
            $decorated[] = $row;
        }

        return $decorated;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function approveDuplicate(int $id): array
    {
        $row = $this->queueRepository->getById($id);
        if ($row === null) {
            return ['ok' => false, 'message' => 'Queue row not found (another Kanit / Kasie may have already actioned it).'];
        }

        if (($row['status'] ?? '') !== 'duplicate_review') {
            $status = (string) ($row['status'] ?? '');

            return ['ok' => false, 'message' => "Row is no longer awaiting review (status: {$status})."];
        }

        $decoded = json_decode(is_string($row['payload'] ?? null) ? $row['payload'] : '', true);
        $norm = SyncDrainHelper::normalizePayload(is_array($decoded) ? $decoded : []);
        if (! $norm['ok']) {
            $this->queueRepository->updateStatus($id, 'error', 'Approve failed - invalid payload: '.$norm['error']);

            return ['ok' => false, 'message' => 'Payload invalid: '.$norm['error']];
        }

        if ($this->operatorRepository->idProductionExists($norm['id_production'])) {
            $this->queueRepository->updateStatus($id, 'done');

            return ['ok' => true, 'message' => 'Row already in production table - marked done.'];
        }

        try {
            $plan = SyncDrainHelper::buildInsertPlan($norm, $norm['id_production'], date('Y-m-d H:i:s'));
            $this->operatorRepository->executeInsertPlan($plan);
        } catch (Throwable $e) {
            $this->queueRepository->updateStatus($id, 'error', 'Approve insert failed: '.$e->getMessage());

            return ['ok' => false, 'message' => 'Insert failed: '.$e->getMessage()];
        }

        $this->queueRepository->updateStatus($id, 'done');

        return ['ok' => true, 'message' => 'Approved and inserted: id_production='.$norm['id_production']];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function rejectDuplicate(int $id): array
    {
        $row = $this->queueRepository->getById($id);
        if ($row === null) {
            return ['ok' => false, 'message' => 'Queue row not found.'];
        }

        if (($row['status'] ?? '') !== 'duplicate_review') {
            $status = (string) ($row['status'] ?? '');

            return ['ok' => false, 'message' => "Row is no longer awaiting review (status: {$status})."];
        }

        $this->queueRepository->deleteById($id);

        return ['ok' => true, 'message' => 'Rejected and removed from queue.'];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{status: string, counter_key: 'done'|'duplicate'|'error', error: string|null}
     */
    private function processOne(array $row): array
    {
        $raw = is_string($row['payload'] ?? null) ? $row['payload'] : '';
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return ['status' => 'error', 'counter_key' => 'error', 'error' => 'Malformed payload JSON'];
        }

        /** @var array<string, mixed> $decoded */
        $norm = SyncDrainHelper::normalizePayload($decoded);
        if (! $norm['ok']) {
            return ['status' => 'error', 'counter_key' => 'error', 'error' => 'Invalid payload: '.$norm['error']];
        }

        $idProduction = $norm['id_production'];

        if ($this->operatorRepository->idProductionExists($idProduction)) {
            return ['status' => 'done', 'counter_key' => 'done', 'error' => null];
        }

        if ($this->isDuplicateByDprKey($norm)) {
            $status = SyncDrainHelper::decideStatus(true, $norm['confirm_duplicate']);

            return [
                'status' => $status,
                'counter_key' => $norm['confirm_duplicate'] ? 'done' : 'duplicate',
                'error' => null,
            ];
        }

        try {
            $plan = SyncDrainHelper::buildInsertPlan($norm, $idProduction, date('Y-m-d H:i:s'));
            $this->operatorRepository->executeInsertPlan($plan);
        } catch (Throwable $e) {
            return ['status' => 'error', 'counter_key' => 'error', 'error' => 'Insert transaction failed: '.$e->getMessage()];
        }

        return ['status' => 'done', 'counter_key' => 'done', 'error' => null];
    }

    /**
     * @param  array{users: list<array<string, mixed>>, confirm_duplicate: bool}  $norm
     */
    private function isDuplicateByDprKey(array $norm): bool
    {
        if ($norm['confirm_duplicate'] || $norm['users'] === []) {
            return false;
        }

        $u = $norm['users'][0];
        $tanggal = is_scalar($u['tanggal'] ?? null) ? (string) $u['tanggal'] : '';
        $mesin = is_scalar($u['mesin'] ?? null) ? (string) $u['mesin'] : '';
        $shift = is_scalar($u['shift'] ?? null) ? (string) $u['shift'] : '';
        $idBom = is_scalar($u['id_bom'] ?? null) ? (string) $u['id_bom'] : '';

        if ($tanggal === '' || $mesin === '' || $shift === '' || $idBom === '') {
            return false;
        }

        return $this->operatorRepository->findDuplicateEntry($tanggal, $mesin, $shift, $idBom) !== null;
    }
}
