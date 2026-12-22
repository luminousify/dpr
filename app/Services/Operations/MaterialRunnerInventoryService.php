<?php

namespace App\Services\Operations;

use App\Repositories\OperationsRepository;

class MaterialRunnerInventoryService
{
    public function __construct(
        private readonly OperationsRepository $repository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function listMaterialTransactions(string $dari, string $sampai): array
    {
        return [
            'rows' => $this->repository->listMaterialTransactions($dari, $sampai),
            'machines' => $this->repository->searchMachines(''),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMaterialByDate(string $tanggal): array
    {
        return $this->repository->listMaterialTransactionsByDate($tanggal);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findMaterialTransaction(string $table, string $pkCol, int|string $id): ?array
    {
        if ($table !== 'material_transaction' || $pkCol !== 'id') {
            return null;
        }

        return $this->repository->findAllowlistedRow($table, $pkCol, $id);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function storeMaterialTransaction(string $table, array $input): bool
    {
        if ($table !== 'material_transaction') {
            return false;
        }

        $rawUsers = isset($input['user']) && is_array($input['user']) ? $input['user'] : [$input];
        $rows = [];
        foreach ($rawUsers as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $filtered = OperationsAllowlist::filterWritable('material_transaction', $entry);
            if ($filtered !== []) {
                $rows[] = $filtered;
            }
        }

        $this->repository->insertAllowlistedBatch('material_transaction', $rows);

        return true;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateMaterialTransaction(string $table, string $pkCol, int|string $id, array $input): bool
    {
        if ($table !== 'material_transaction' || $pkCol !== 'id') {
            return false;
        }

        $payload = isset($input['user']) && is_array($input['user']) && is_array($input['user'][0] ?? null)
            ? $input['user'][0]
            : $input;

        $filtered = OperationsAllowlist::filterWritable('material_transaction', $payload);
        if ($filtered !== []) {
            $this->repository->updateAllowlistedRow('material_transaction', 'id', $id, $filtered);
        }

        return true;
    }

    public function deleteMaterialTransaction(string $table, string $pkCol, int|string $id): bool
    {
        if ($table !== 'material_transaction' || $pkCol !== 'id') {
            return false;
        }

        $this->repository->deleteAllowlistedRow('material_transaction', 'id', $id);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function reportByMachine(int $noMesin, int $year, int $month): array
    {
        return [
            'rows' => $this->repository->reportMaterialByMachine($noMesin, $year, $month),
            'machines' => $this->repository->searchMachines(''),
            'mesin' => $noMesin,
            'tahun' => $year,
            'bulan' => $month,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function reportByPart(string $product, int $year, int $month): array
    {
        return $this->repository->reportMaterialByPart($product, $year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function reportByMaterial(string $material, int $year, int $month): array
    {
        return $this->repository->reportMaterialByMaterial($material, $year, $month);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function autocompleteProductOrMaterial(string $term, ?string $type = null): array
    {
        $rows = $this->repository->searchProducts($term, $type);
        $out = [];
        foreach ($rows as $row) {
            $kode = is_scalar($row['kode_product'] ?? null) ? (string) $row['kode_product'] : '';
            $nama = is_scalar($row['nama_product'] ?? null) ? (string) $row['nama_product'] : '';
            $out[] = [
                'label' => "{$kode} - {$nama}",
                'kode_product' => $kode,
                'nama_product' => $nama,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRunnerByDate(string $tanggal): array
    {
        return $this->repository->listRunnerByDate($tanggal);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRunnerForEdit(string $tanggal, string $kodeProduct, ?string $noMesin): array
    {
        return $this->repository->listRunnerForEdit($tanggal, rawurldecode($kodeProduct), $noMesin);
    }

    public function updateRunnerProduction(int $idProductionOp, float $lossPurge, float $runner): void
    {
        $this->repository->updateRunnerProduction($idProductionOp, $lossPurge, $runner);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllProducts(): array
    {
        return $this->repository->listAllProducts();
    }

    /**
     * @return array{product: array<string, mixed>|null, history: list<array<string, mixed>>}
     */
    public function inventoryProductBundle(int $idProduct, ?string $yearMonth = null): array
    {
        return [
            'product' => $this->repository->findProductById($idProduct),
            'history' => $this->repository->listInventoryProductHistory($idProduct, $yearMonth),
        ];
    }
}
