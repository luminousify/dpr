<?php

namespace App\Repositories;

use App\Repositories\Concerns\MapsQueryRows;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class SyncQueueRepository
{
    use MapsQueryRows;

    private const TABLE = 't_sync_queue';

    private const ER_DUP_ENTRY = 1062;

    /** @var list<string> */
    private const FINAL_STATUSES = ['done', 'error', 'duplicate_review'];

    /**
     * @param  array{id_production: string, payload: string, status: string}  $row
     * @return 'inserted'|'duplicate'|'failed'
     */
    public function enqueue(array $row): string
    {
        try {
            DB::table(self::TABLE)->insert($row);

            return 'inserted';
        } catch (QueryException $e) {
            $driverCode = $e->errorInfo[1] ?? null;
            if ((int) $driverCode === self::ER_DUP_ENTRY) {
                return 'duplicate';
            }

            return 'failed';
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchPending(int $limit = 50): array
    {
        $clamped = max(1, min(200, $limit));

        return $this->mapRows(
            DB::table(self::TABLE)
                ->select(['id', 'id_production', 'payload', 'created_at'])
                ->where('status', 'pending')
                ->orderBy('created_at', 'asc')
                ->orderBy('id', 'asc')
                ->limit($clamped)
                ->get(),
        );
    }

    public function tryClaim(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $affected = DB::table(self::TABLE)
            ->where('id', $id)
            ->where('status', 'pending')
            ->update(['status' => 'processing']);

        return $affected > 0;
    }

    public function updateStatus(int $id, string $status, ?string $errorMessage = null): void
    {
        if ($id <= 0) {
            return;
        }

        if (! in_array($status, self::FINAL_STATUSES, true)) {
            $status = 'error';
            $errorMessage = 'Internal drain error: bad status value';
        }

        $data = [
            'status' => $status,
            'processed_at' => date('Y-m-d H:i:s'),
        ];

        if ($status === 'error' && $errorMessage !== null) {
            $data['error_message'] = mb_strcut($errorMessage, 0, 65000, 'UTF-8');
        }

        DB::table(self::TABLE)->where('id', $id)->update($data);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchDuplicateReview(int $limit = 500): array
    {
        $clamped = max(1, min(500, $limit));

        return $this->mapRows(
            DB::table(self::TABLE)
                ->select(['id', 'id_production', 'payload', 'status', 'error_message', 'created_at', 'processed_at'])
                ->where('status', 'duplicate_review')
                ->orderBy('id', 'desc')
                ->limit($clamped)
                ->get(),
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        return $this->mapRow(
            DB::table(self::TABLE)
                ->select(['id', 'id_production', 'payload', 'status', 'error_message', 'created_at', 'processed_at'])
                ->where('id', $id)
                ->first(),
        );
    }

    public function deleteById(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        return DB::table(self::TABLE)->where('id', $id)->delete() > 0;
    }
}
