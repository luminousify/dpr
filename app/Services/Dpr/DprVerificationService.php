<?php

namespace App\Services\Dpr;

use App\Repositories\DprRepository;

class DprVerificationService
{
    public function __construct(
        private readonly DprRepository $repository,
    ) {}

    public function verifyKanit(int $idProductionOp): void
    {
        $this->repository->verifyKanitById($idProductionOp);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listVerifKasi(string $dari, string $sampai, string $shift): array
    {
        return $this->repository->listVerifKasiRows($dari, $sampai, $shift);
    }

    public function verifyKasi(string $tanggal, string $shift, string $picKasi): void
    {
        $this->repository->verifyKasiByDateShift($tanggal, $shift, $picKasi);
    }
}
