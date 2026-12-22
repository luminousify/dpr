<?php

namespace App\Services\Dashboard;

use App\Repositories\DashboardRepository;

class DashboardService
{
    public function __construct(
        private readonly DashboardRepository $repository,
    ) {}

    /**
     * @return array{
     *   tanggal: string,
     *   shift: string,
     *   header: array<string, mixed>,
     *   machineRecap: list<array<string, mixed>>,
     *   ngLtByKanit: list<array<string, mixed>>
     * }
     */
    public function snapshot(string $tanggal, string $shift = 'All'): array
    {
        return [
            'tanggal' => $tanggal,
            'shift' => $shift,
            'header' => $this->repository->headerMetrics($tanggal, $shift),
            'machineRecap' => $this->repository->machineRecap($tanggal),
            'ngLtByKanit' => $this->repository->ngLtByKanit($tanggal),
        ];
    }
}
