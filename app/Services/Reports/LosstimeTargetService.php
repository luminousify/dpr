<?php

namespace App\Services\Reports;

use App\Repositories\LosstimeTargetRepository;

class LosstimeTargetService
{
    public function __construct(
        private readonly LosstimeTargetRepository $repository,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function listByPeriod(int $tahun, int $bulan): array
    {
        return $this->repository->listByPeriod($tahun, $bulan);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function sumByEachMonth(int $tahun): array
    {
        return $this->repository->sumByEachMonth($tahun);
    }

    /**
     * @return array{success: bool, message?: string, data?: array<string, mixed>|null}
     */
    public function create(int $tahun, int $bulan, string $bagian, float $targetPercent, ?string $actor): array
    {
        $bagian = trim($bagian);
        if ($tahun <= 0 || $bulan < 1 || $bulan > 12 || $bagian === '' || $targetPercent < 0 || $targetPercent > 100) {
            return ['success' => false, 'message' => 'Invalid input'];
        }

        $id = $this->repository->create([
            'tahun' => $tahun,
            'bulan' => $bulan,
            'bagian' => $bagian,
            'target_percent' => $targetPercent,
            'created_by' => $actor,
            'updated_by' => $actor,
        ]);

        if ($id === null) {
            return ['success' => false, 'message' => 'Create failed (possibly duplicate)'];
        }

        return [
            'success' => true,
            'data' => $this->repository->findById($id),
        ];
    }

    /**
     * @return array{success: bool, message?: string, data?: array<string, mixed>|null}
     */
    public function update(int $id, float $targetPercent, ?string $actor): array
    {
        if ($targetPercent < 0 || $targetPercent > 100) {
            return ['success' => false, 'message' => 'Invalid target'];
        }

        $ok = $this->repository->update($id, [
            'target_percent' => $targetPercent,
            'updated_by' => $actor,
        ]);

        return [
            'success' => $ok,
            'data' => $this->repository->findById($id),
        ];
    }

    public function delete(int $id): bool
    {
        return $this->repository->delete($id);
    }

    /**
     * @return array{success: bool, copied_count?: int, message: string}
     */
    public function autoCopyFromPreviousMonth(int $tahun, int $bulan, string $actor): array
    {
        if ($tahun <= 0 || $bulan < 1 || $bulan > 12) {
            return ['success' => false, 'message' => 'Invalid year or month'];
        }

        if ($this->repository->countByPeriod($tahun, $bulan) > 0) {
            return ['success' => false, 'message' => 'No targets to copy or targets already exist'];
        }

        [$prevTahun, $prevBulan] = $bulan === 1 ? [$tahun - 1, 12] : [$tahun, $bulan - 1];
        $prevRows = $this->repository->listByPeriod($prevTahun, $prevBulan);

        if ($prevRows === []) {
            return ['success' => false, 'message' => 'No targets to copy or targets already exist'];
        }

        $targets = $this->extractTargetPairs($prevRows);
        $copied = $this->repository->replacePeriodTargets($tahun, $bulan, $targets, $actor !== '' ? $actor : 'system_auto_copy');

        return [
            'success' => true,
            'copied_count' => $copied,
            'message' => "Successfully copied {$copied} targets",
        ];
    }

    /**
     * @return array{success: bool, months_count?: int, copied_count?: int, message: string}
     */
    public function copyToNextMonths(int $tahun, int $bulan, int $monthsCount, string $actor): array
    {
        if ($tahun <= 0 || $bulan < 1 || $bulan > 12 || $monthsCount < 1 || $monthsCount > 12) {
            return ['success' => false, 'message' => 'Invalid parameters'];
        }

        $currentRows = $this->repository->listByPeriod($tahun, $bulan);
        if ($currentRows === []) {
            return ['success' => false, 'message' => 'No targets to copy'];
        }

        $targets = $this->extractTargetPairs($currentRows);
        $copiedTotal = 0;

        for ($i = 1; $i <= $monthsCount; $i++) {
            $targetTahun = $tahun;
            $targetBulan = $bulan + $i;
            while ($targetBulan > 12) {
                $targetTahun++;
                $targetBulan -= 12;
            }

            $copiedTotal += $this->repository->replacePeriodTargets(
                $targetTahun,
                $targetBulan,
                $targets,
                $actor !== '' ? $actor : 'system_copy',
            );
        }

        return [
            'success' => true,
            'months_count' => $monthsCount,
            'copied_count' => $copiedTotal,
            'message' => "Successfully copied targets to {$monthsCount} month(s)",
        ];
    }

    /**
     * @return array{has_targets: bool, has_previous_targets: bool, can_copy: bool, status: string}
     */
    public function getMonthStatus(int $tahun, int $bulan): array
    {
        $currentCount = $this->repository->countByPeriod($tahun, $bulan);
        [$prevTahun, $prevBulan] = $bulan === 1 ? [$tahun - 1, 12] : [$tahun, $bulan - 1];
        $prevCount = $this->repository->countByPeriod($prevTahun, $prevBulan);

        return [
            'has_targets' => $currentCount > 0,
            'has_previous_targets' => $prevCount > 0,
            'can_copy' => $currentCount === 0 && $prevCount > 0,
            'status' => $currentCount > 0 ? 'has_targets' : ($prevCount > 0 ? 'can_copy' : 'no_data'),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{bagian: string, target_percent: float}>
     */
    private function extractTargetPairs(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            $bagian = is_scalar($row['bagian'] ?? null) ? (string) $row['bagian'] : '';
            if ($bagian === '') {
                continue;
            }
            $out[] = [
                'bagian' => $bagian,
                'target_percent' => is_numeric($row['target_percent'] ?? null) ? (float) $row['target_percent'] : 0.0,
            ];
        }

        return $out;
    }
}
