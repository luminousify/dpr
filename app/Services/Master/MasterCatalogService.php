<?php

namespace App\Services\Master;

use App\Repositories\MasterRepository;

/**
 * Deep module orchestrating all Master Data catalogs (Product, BOM, Mesin,
 * Operator, Defect & Categories, User, Work Days, Targets, Supply, Cutting Tools).
 */
class MasterCatalogService
{
    public function __construct(
        private readonly MasterRepository $repository,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function listProducts(?string $divisi = null, ?string $keyword = null): array
    {
        if ($keyword !== null && trim($keyword) !== '' && $divisi !== null && $divisi !== '') {
            return $this->repository->searchProducts($divisi, trim($keyword));
        }

        return $this->repository->listDefaultProducts();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getProduct(int $idProduct): ?array
    {
        return $this->repository->findByKey('t_product', 'id_product', $idProduct);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateProduct(int $idProduct, array $input): void
    {
        $filtered = MasterAllowlist::filterWritableRow('t_product', $input);
        if (array_key_exists('mp_standar', $filtered) && ($filtered['mp_standar'] === '' || $filtered['mp_standar'] === null)) {
            $filtered['mp_standar'] = null;
        }
        $this->repository->updateByKey('t_product', 'id_product', $idProduct, $filtered);
    }

    public function deleteProduct(int $idProduct): void
    {
        $this->repository->deleteByKey('t_product', 'id_product', $idProduct);
    }

    public function checkDuplicateKodeProduct(string $kodeProduct, ?int $excludeId = null): bool
    {
        if (trim($kodeProduct) === '') {
            return false;
        }

        return $this->repository->duplicateKodeProductExists($kodeProduct, $excludeId);
    }

    public function updateProductDiscontinue(int $idProduct, int $discontinue): bool
    {
        return $this->repository->updateByKey('t_product', 'id_product', $idProduct, ['discontinue' => $discontinue]) >= 0;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listBoms(): array
    {
        return $this->repository->listMasterBom();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getBom(int $idBom): ?array
    {
        return $this->repository->findBomWithDetails($idBom);
    }

    /**
     * @param  array<mixed>  $boms
     * @param  array<mixed>  $details
     */
    public function createBom(array $boms, array $details): void
    {
        $cleanBoms = [];
        foreach ($boms as $bom) {
            if (is_array($bom)) {
                /** @var array<string, mixed> $bom */
                $cleanBoms[] = $bom;
            }
        }

        $cleanDetails = [];
        foreach ($details as $detail) {
            if (is_array($detail)) {
                /** @var array<string, mixed> $detail */
                $cleanDetails[] = $detail;
            }
        }

        $this->repository->insertBomWithDetails($cleanBoms, $cleanDetails);
    }

    /**
     * @param  array<string, mixed>  $bomData
     */
    public function updateBom(int $idBom, array $bomData, ?int $idProductRelease = null): void
    {
        $detailData = $idProductRelease !== null ? ['id_product' => $idProductRelease] : null;
        $this->repository->updateBomWithDetail($idBom, $bomData, $detailData);
    }

    public function deleteBom(int $idBom): void
    {
        $this->repository->deleteBomWithDetails($idBom);
    }

    public function nextBomId(): int
    {
        return $this->repository->maxBomId() + 1;
    }

    public function checkDuplicateBomByProduct(int $idProduct, ?int $excludeId = null): bool
    {
        return $this->repository->duplicateBomByProductExists($idProduct, $excludeId);
    }

    public function updateBomDiscontinue(int $idBom, int $discontinue): bool
    {
        $status = $discontinue === 1 ? 'NON AKTIF' : null;

        return $this->repository->updateByKey('t_bom', 'id_bom', $idBom, ['aktif_non_aktif' => $status]) >= 0;
    }

    /**
     * @return list<array{id: int|string, nama: string, text: string, mp_standar: mixed}>
     */
    public function searchProductRelease(string $searchTerm): array
    {
        return $this->repository->searchProductRelease($searchTerm);
    }

    /**
     * @return array{machines: list<array<string, mixed>>, machine_names: list<array<string, mixed>>}
     */
    public function listMachines(): array
    {
        return [
            'machines' => $this->repository->listMachinesWithNames(),
            'machine_names' => $this->repository->listMachineNames(),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMachineNames(): array
    {
        return $this->repository->listMachineNames();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listOperators(): array
    {
        $rows = $this->repository->allRows('t_operator', 'nama_operator', 'asc');

        return array_map(static function (array $row): array {
            unset($row['password_op']);

            return $row;
        }, $rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listDefects(): array
    {
        return $this->repository->allRows('t_defectdanlosstime', 'nama', 'asc');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listDefectCategories(): array
    {
        return $this->repository->listDefectCategories();
    }

    public function addDefectCategory(string $namaKategori): bool
    {
        return $this->repository->addDefectCategory(trim($namaKategori));
    }

    public function deleteDefectCategory(int $id): bool
    {
        return $this->repository->deleteDefectCategory($id);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listUsers(): array
    {
        $rows = $this->repository->allRows('user', 'user_name', 'asc');

        return array_map(static function (array $row): array {
            unset($row['password']);

            return $row;
        }, $rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listWorkDays(): array
    {
        return $this->repository->allRows('year_day', 'tahun_bulan', 'desc');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listTargetProduksi(): array
    {
        return $this->repository->allRows('target_produksi', 'tahun', 'desc');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listTargetPpm(): array
    {
        return $this->repository->allRows('ppm_target', 'tahun', 'desc');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listFCostTarget(): array
    {
        return $this->repository->allRows('f_cost_target', 'tahun', 'desc');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMasterSupply(): array
    {
        return $this->repository->allRows('master_supply', 'id', 'desc');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMasterSupply(int $id): ?array
    {
        return $this->repository->findByKey('master_supply', 'id', $id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMasterSupply(int $id, array $data): bool
    {
        $filtered = MasterAllowlist::filterWritableRow('master_supply', $data);

        return $this->repository->updateByKey('master_supply', 'id', $id, $filtered) >= 0;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listCuttingTools(): array
    {
        return $this->repository->allRows('cutting_tools', 'id', 'desc');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getCuttingTool(int $id): ?array
    {
        return $this->repository->findByKey('cutting_tools', 'id', $id);
    }

    public function addCuttingTool(string $code, string $codeGroup): int
    {
        return $this->repository->insertRow('cutting_tools', [
            'code' => trim($code),
            'code_group' => trim($codeGroup),
        ]);
    }

    public function updateCuttingTool(int $id, string $code, string $codeGroup): void
    {
        $this->repository->updateByKey('cutting_tools', 'id', $id, [
            'code' => trim($code),
            'code_group' => trim($codeGroup),
        ]);
    }

    public function deleteCuttingTool(int $id): void
    {
        $this->repository->deleteByKey('cutting_tools', 'id', $id);
    }
}
