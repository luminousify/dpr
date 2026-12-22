<?php

namespace App\Services\Operator;

use App\Repositories\OperatorRepository;
use App\Services\Dpr\DprBatchBuilder;

class OperatorDprService
{
    public function __construct(
        private readonly OperatorRepository $repository,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function listKanit(): array
    {
        return $this->repository->listKanitOperators();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listOperatorRecords(string $operatorName): array
    {
        return $this->repository->listOperatorDpr($operatorName);
    }

    /**
     * @return array{
     *   production: array<string, mixed>|null,
     *   releases: list<array<string, mixed>>,
     *   defects: list<array<string, mixed>>,
     *   losstimes: list<array<string, mixed>>,
     *   cuttingTools: list<array<string, mixed>>,
     *   kanit: list<array<string, mixed>>
     * }
     */
    public function getReceiptBundle(string $idProduction): array
    {
        return [
            'production' => $this->repository->findProductionHeader($idProduction),
            'releases' => $this->repository->listProductionRelease($idProduction),
            'defects' => $this->repository->listProductionDl($idProduction, 'NG'),
            'losstimes' => $this->repository->listProductionDl($idProduction, 'LT'),
            'cuttingTools' => $this->repository->listCuttingToolsUsage($idProduction),
            'kanit' => $this->repository->listKanitOperators(),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{ok: true, id_production: string}|array{ok: false, error: string}
     */
    public function submitLegacyDpr(array $input): array
    {
        $users = isset($input['user']) && is_array($input['user']) ? $input['user'] : [];
        if ($users === [] || ! is_array($users[0] ?? null) || empty($users[0]['id_bom'])) {
            return ['ok' => false, 'error' => 'BOM wajib dipilih.'];
        }

        $idProduction = trim((string) ($input['id_production'] ?? ''));
        if ($idProduction === '') {
            return ['ok' => false, 'error' => 'ID Produksi wajib diisi.'];
        }

        if ($this->repository->idProductionExists($idProduction)) {
            return ['ok' => false, 'error' => 'Gagal menambahkan, data yang anda input sudah ada!'];
        }

        $confirmDuplicate = ($input['confirm_duplicate'] ?? null) === '1'
            || ($input['confirm_duplicate'] ?? null) === 1
            || ($input['confirm_duplicate'] ?? null) === true;

        if (! $confirmDuplicate) {
            foreach ($users as $u) {
                if (! is_array($u)) {
                    continue;
                }
                $tanggal = (string) ($u['tanggal'] ?? '');
                $mesin = (string) ($u['mesin'] ?? '');
                $shift = (string) ($u['shift'] ?? '');
                $idBom = (string) ($u['id_bom'] ?? '');

                if ($tanggal !== '' && $mesin !== '' && $shift !== '' && $idBom !== '') {
                    $dup = $this->repository->findDuplicateEntry($tanggal, $mesin, $shift, $idBom);
                    if ($dup !== null) {
                        $opName = (string) ($dup['operator'] ?? '');
                        $qtyOk = (string) ($dup['qty_ok'] ?? '');
                        $tglIn = (string) ($dup['tanggal_input'] ?? '');

                        return [
                            'ok' => false,
                            'error' => "Duplikat terdeteksi: tanggal {$tanggal}, mesin {$mesin}, shift {$shift} sudah diinput (operator: {$opName}, qty OK: {$qtyOk}, jam input: {$tglIn}). Jika benar-benar perlu menambah, kirim ulang dengan centang \"Konfirmasi duplikat\".",
                        ];
                    }
                }
            }
        }

        if (isset($users[0]['nett_prod']) && is_numeric($users[0]['nett_prod'])) {
            $users[0]['nett_prod'] = (int) round((float) $users[0]['nett_prod']);
        }
        if (isset($users[0]['gross_prod']) && is_numeric($users[0]['gross_prod'])) {
            $users[0]['gross_prod'] = (int) round((float) $users[0]['gross_prod']);
        }

        $runner = is_scalar($input['runner'] ?? null) ? (string) $input['runner'] : '';
        $lotGlobal = is_scalar($input['lot_global'] ?? null)
            ? (string) $input['lot_global']
            : (is_scalar($users[0]['lot_global'] ?? null) ? (string) $users[0]['lot_global'] : '');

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

        $ctRaw = $input['cutting_tools_ids'] ?? ($input['cutting_tools_id'] ?? []);
        $ctRows = DprBatchBuilder::buildCuttingToolsRows(
            is_array($ctRaw) ? $ctRaw : [],
            $idProduction,
        );

        $this->repository->executeInsertPlan([
            ['table' => 't_production_op', 'rows' => $userRows],
            ['table' => 't_production_op_dl', 'rows' => $detailRows],
            ['table' => 't_production_op_dl', 'rows' => $detailLtRows],
            ['table' => 't_production_op_release', 'rows' => $ressRows],
            ['table' => 't_production_op_cutting_tools_usage', 'rows' => $ctRows],
        ]);

        return ['ok' => true, 'id_production' => $idProduction];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function autocompleteBom(string $term): array
    {
        $rows = $this->repository->searchBom($term, 10);
        $out = [];
        foreach ($rows as $row) {
            $idBom = $row['id_bom'] ?? '';
            $namaBom = is_scalar($row['nama_bom'] ?? null) ? (string) $row['nama_bom'] : '';
            $kodePr = is_scalar($row['kode_product'] ?? null) ? (string) $row['kode_product'] : '';
            $namaPr = is_scalar($row['nama_product'] ?? null) ? (string) $row['nama_product'] : '';
            $namaProses = is_scalar($row['nama_proses'] ?? null) ? (string) $row['nama_proses'] : '';

            $out[] = [
                'label' => $idBom.' ( '.$namaBom.' )',
                'kp_pr' => $kodePr.' ( '.$namaPr.' - '.$namaProses.' )',
                'id_bom' => $idBom,
                'cyt_mp_bom' => $row['cyt_mp_bom'] ?? null,
                'cyt_mc_bom' => $row['cyt_mc_bom'] ?? null,
                'cyt_quo' => $row['cyt_quo'] ?? null,
                'target_shift' => $row['target_shift'] ?? null,
                'id_pr' => $row['id_product'] ?? null,
                'cavity_product' => $row['cavity'] ?? null,
                'customer' => $row['customer'] ?? null,
                'kode_proses' => $row['kode_proses'] ?? null,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listBomMachines(string $idBom): array
    {
        return $this->repository->listBomMachines($idBom);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listBomReleaseItems(string $idBom): array
    {
        return $this->repository->listBomReleaseItems($idBom);
    }

    /**
     * @return list<array{label: string, kategori: mixed, type: mixed, satuan: mixed}>
     */
    public function autocompleteDefectOrLosstime(string $term, string $type): array
    {
        $rows = $this->repository->searchDefectOrLosstime($term, $type);
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                'label' => is_scalar($row['nama'] ?? null) ? (string) $row['nama'] : '',
                'kategori' => $row['kategori_defect'] ?? '',
                'type' => $row['type'] ?? $type,
                'satuan' => $row['satuan'] ?? '',
            ];
        }

        return $out;
    }

    /**
     * @return list<array{id: mixed, label: string, value: string}>
     */
    public function autocompleteCuttingTools(?string $term): array
    {
        $rows = $this->repository->searchCuttingTools($term);
        $out = [];
        foreach ($rows as $row) {
            $code = is_scalar($row['code'] ?? null) ? trim((string) $row['code']) : '';
            if ($code === '') {
                continue;
            }
            $out[] = [
                'id' => $row['id'] ?? null,
                'label' => $code,
                'value' => $code,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function checkProductionPlan(string $date): array
    {
        $rows = $this->repository->searchProductionPlanByDate($date);
        $out = [];
        foreach ($rows as $row) {
            $idBom = is_scalar($row['id_bom'] ?? null) ? (string) $row['id_bom'] : '';
            $kode = is_scalar($row['kode_produk'] ?? null) ? (string) $row['kode_produk'] : '';
            $nama = is_scalar($row['nama_produk'] ?? null) ? (string) $row['nama_produk'] : '';
            $out[] = [
                'kp_pr' => "{$idBom} ( {$kode} ( {$nama} ) )",
                'nama_produk' => $nama,
                'material_name' => $row['material_name'] ?? '',
                'prod_qty' => $row['prod_qty'] ?? 0,
                'no_mesin' => $row['no_mesin'] ?? '',
                'cavity' => $row['cavity'] ?? 1,
                'id_bom' => $idBom,
                'cyt_mc' => $row['cyt_mc'] ?? 0,
            ];
        }

        return $out;
    }
}
