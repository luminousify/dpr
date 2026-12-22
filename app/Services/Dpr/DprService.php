<?php

namespace App\Services\Dpr;

use App\Models\AdminUser;
use App\Repositories\DprRepository;
use App\Repositories\OperatorRepository;

class DprService
{
    public function __construct(
        private readonly DprRepository $dprRepository,
        private readonly OperatorRepository $operatorRepository,
    ) {}

    /**
     * @return array{
     *   rows: list<array<string, mixed>>,
     *   verifKasi: list<array<string, mixed>>,
     *   verifKanitSummary: list<array<string, mixed>>,
     *   verifKasiSummary: list<array<string, mixed>>
     * }
     */
    public function getListingBundle(string $dari, string $sampai, string $shift, AdminUser $user): array
    {
        $kanitScope = strtolower((string) $user->posisi) === 'kanit'
            ? (string) $user->nama_actor
            : null;

        return [
            'rows' => $this->dprRepository->listProductionPivot($dari, $sampai, $shift, $kanitScope),
            'verifKasi' => $this->dprRepository->listVerifKasiRows($dari, $sampai, $shift),
            'verifKanitSummary' => $this->dprRepository->listVerifKanitSummary($dari, $sampai, $shift),
            'verifKasiSummary' => $this->dprRepository->listVerifKasiSummary($dari, $sampai),
        ];
    }

    /**
     * @return array{kanit: list<array<string, mixed>>, operators: list<array<string, mixed>>}
     */
    public function getCreateFormLookups(): array
    {
        return [
            'kanit' => $this->dprRepository->listOperatorsByRole('kanit'),
            'operators' => $this->dprRepository->listOperatorsByRole('operator'),
        ];
    }

    /**
     * @return array{
     *   production: array<string, mixed>|null,
     *   releases: list<array<string, mixed>>,
     *   defects: list<array<string, mixed>>,
     *   losstimes: list<array<string, mixed>>,
     *   cuttingTools: list<array<string, mixed>>,
     *   allCuttingTools: list<array<string, mixed>>,
     *   kanit: list<array<string, mixed>>
     * }
     */
    public function getDetailBundle(string $idProduction): array
    {
        return [
            'production' => $this->operatorRepository->findProductionHeader($idProduction),
            'releases' => $this->operatorRepository->listProductionRelease($idProduction),
            'defects' => $this->operatorRepository->listProductionDl($idProduction, 'NG'),
            'losstimes' => $this->operatorRepository->listProductionDl($idProduction, 'LT'),
            'cuttingTools' => $this->operatorRepository->listCuttingToolsUsage($idProduction),
            'allCuttingTools' => $this->operatorRepository->searchCuttingTools(null),
            'kanit' => $this->dprRepository->listOperatorsByRole('kanit'),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function createAdminDpr(array $input): string
    {
        $users = isset($input['user']) && is_array($input['user']) ? $input['user'] : [];
        if ($users !== [] && is_array($users[0] ?? null)) {
            if (isset($users[0]['nett_prod']) && is_numeric($users[0]['nett_prod'])) {
                $users[0]['nett_prod'] = (int) round((float) $users[0]['nett_prod']);
            }
            if (isset($users[0]['gross_prod']) && is_numeric($users[0]['gross_prod'])) {
                $users[0]['gross_prod'] = (int) round((float) $users[0]['gross_prod']);
            }
        }

        $idProduction = trim((string) ($input['id_production'] ?? ''));
        if ($idProduction === '') {
            $idProduction = date('ymdHis').random_int(100, 999);
        }

        $lotGlobal = is_scalar($input['lotGlobalSave'] ?? null)
            ? (string) $input['lotGlobalSave']
            : (is_scalar($input['lot_global'] ?? null) ? (string) $input['lot_global'] : '');

        $runner = is_scalar($input['runner'] ?? null) ? (string) $input['runner'] : '';

        $userRows = DprBatchBuilder::buildProductionOpRows($users, [
            'lot_global' => $lotGlobal,
            'tanggal_input' => date('Y-m-d H:i:s'),
            'runner' => $runner,
            'id_production' => $idProduction,
        ]);

        $detailRows = DprBatchBuilder::buildChildRows(
            is_array($input['detail'] ?? null) ? $input['detail'] : [],
            ['id_production' => $idProduction],
        );

        $detailLtRows = DprBatchBuilder::buildChildRows(
            is_array($input['detailLT'] ?? null) ? $input['detailLT'] : [],
            ['id_production' => $idProduction],
        );

        $ressRows = DprBatchBuilder::buildChildRows(
            is_array($input['ress'] ?? null) ? $input['ress'] : [],
            ['runner' => $runner, 'id_production' => $idProduction],
        );

        $ctRaw = $input['cutting_tools_id'] ?? ($input['cutting_tools_ids'] ?? []);
        $ctRows = DprBatchBuilder::buildCuttingToolsRows(
            is_array($ctRaw) ? $ctRaw : [],
            $idProduction,
        );

        $this->operatorRepository->executeInsertPlan([
            ['table' => 't_production_op', 'rows' => $userRows],
            ['table' => 't_production_op_dl', 'rows' => $detailRows],
            ['table' => 't_production_op_dl', 'rows' => $detailLtRows],
            ['table' => 't_production_op_release', 'rows' => $ressRows],
            ['table' => 't_production_op_cutting_tools_usage', 'rows' => $ctRows],
        ]);

        return $idProduction;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateAdminDpr(array $input): void
    {
        $idProduction = trim((string) ($input['id_production'] ?? ''));
        if ($idProduction === '') {
            return;
        }

        $users = isset($input['user']) && is_array($input['user']) ? $input['user'] : [];
        if ($users !== [] && is_array($users[0] ?? null)) {
            $u = $users[0];
            unset($u['qty_lt_minutes']);

            if (isset($u['nett_prod']) && is_numeric($u['nett_prod'])) {
                $u['nett_prod'] = (int) round((float) $u['nett_prod']);
            }
            if (isset($u['gross_prod']) && is_numeric($u['gross_prod'])) {
                $u['gross_prod'] = (int) round((float) $u['gross_prod']);
            }

            $allowed = [
                'tanggal', 'shift', 'operator', 'kanit', 'group', 'mesin', 'proses', 'customer',
                'id_bom', 'nwt_mp', 'ot_mp', 'lot_global', 'ct_mc', 'ct_mp', 'ct_mc_aktual',
                'ct_mp_aktual', 'target_mc', 'target', 'qty_ok', 'qty_ng', 'qty_lt', 'runner',
                'loss_purge', 'cavity', 'cavity2', 'tooling', 'nett_prod', 'gross_prod',
                'production_time', 'lot_material_no', 'keterangan',
            ];

            $payload = [];
            foreach ($allowed as $col) {
                if (array_key_exists($col, $u)) {
                    $payload[$col] = $u[$col];
                }
            }

            if ($payload !== []) {
                $this->dprRepository->updateProductionOp($idProduction, $payload);
            }
        }

        if (array_key_exists('cutting_tools_ids', $input)) {
            $rawTools = is_array($input['cutting_tools_ids']) ? $input['cutting_tools_ids'] : [];
            $toolIds = [];
            foreach ($rawTools as $tid) {
                if (is_int($tid) || is_string($tid)) {
                    $toolIds[] = $tid;
                }
            }
            $this->dprRepository->syncCuttingTools($idProduction, $toolIds);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function addDetailRow(array $input, string $defaultType): int
    {
        return $this->dprRepository->insertDetailDl([
            'id_production' => (string) ($input['id_production'] ?? ''),
            'nama' => (string) ($input['nama'] ?? ''),
            'kategori' => (string) ($input['kategori'] ?? ''),
            'type' => strtoupper((string) ($input['type'] ?? $defaultType)),
            'satuan' => (string) ($input['satuan'] ?? ($defaultType === 'LT' ? 'Jam' : 'Pcs')),
            'qty' => is_numeric($input['qty'] ?? null) ? (float) $input['qty'] : 0,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function loadDetailRows(string $idProduction, string $type): array
    {
        return $this->operatorRepository->listProductionDl($idProduction, strtoupper($type));
    }

    public function deleteDetailRow(int $idDl, string $idProduction, string $type): ?float
    {
        $normalized = strtoupper($type);
        if (! in_array($normalized, ['NG', 'LT'], true)) {
            return null;
        }

        return $this->dprRepository->deleteDetailDlAndRecalculate($idDl, $idProduction, $normalized);
    }

    public function deleteProduction(string $idProduction): void
    {
        $this->dprRepository->deleteProductionCascade($idProduction);
    }
}
