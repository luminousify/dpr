<?php

namespace App\Repositories;

use App\Repositories\Concerns\MapsQueryRows;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class LosstimeTargetRepository
{
    use MapsQueryRows;

    /**
     * @return list<array<string, mixed>>
     */
    public function listByPeriod(int $tahun, int $bulan): array
    {
        return $this->mapRows(
            DB::table('t_losstime_target')
                ->select(['id', 'tahun', 'bulan', 'bagian', 'target_percent', 'created_by', 'updated_by', 'created_at', 'updated_at'])
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->orderBy('bagian')
                ->get()
                ->all(),
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $row = DB::table('t_losstime_target')
            ->select(['id', 'tahun', 'bulan', 'bagian', 'target_percent', 'created_by', 'updated_by', 'created_at', 'updated_at'])
            ->where('id', $id)
            ->first();

        return $row !== null ? (array) $row : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(array $payload): ?int
    {
        try {
            return DB::table('t_losstime_target')->insertGetId($payload);
        } catch (QueryException) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(int $id, array $payload): bool
    {
        return DB::table('t_losstime_target')
            ->where('id', $id)
            ->update($payload) >= 0;
    }

    public function delete(int $id): bool
    {
        return DB::table('t_losstime_target')->where('id', $id)->delete() > 0;
    }

    public function countByPeriod(int $tahun, int $bulan): int
    {
        return DB::table('t_losstime_target')
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->count();
    }

    /**
     * @param  list<array{bagian: string, target_percent: float}>  $targets
     */
    public function replacePeriodTargets(int $tahun, int $bulan, array $targets, string $actor): int
    {
        return DB::transaction(function () use ($tahun, $bulan, $targets, $actor): int {
            DB::table('t_losstime_target')
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->delete();

            $rows = [];
            foreach ($targets as $item) {
                $rows[] = [
                    'tahun' => $tahun,
                    'bulan' => $bulan,
                    'bagian' => $item['bagian'],
                    'target_percent' => $item['target_percent'],
                    'created_by' => $actor,
                    'updated_by' => $actor,
                ];
            }

            if ($rows !== []) {
                DB::table('t_losstime_target')->insert($rows);
            }

            return count($rows);
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function sumByEachMonth(int $tahun): array
    {
        return $this->mapRows(DB::select(
            'SELECT bulan, COALESCE(SUM(target_percent), 0) AS total_target
             FROM t_losstime_target
             WHERE tahun = ?
             GROUP BY bulan
             ORDER BY bulan ASC',
            [$tahun],
        ));
    }
}
