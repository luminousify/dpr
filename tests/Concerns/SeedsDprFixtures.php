<?php

namespace Tests\Concerns;

use App\Models\AdminUser;
use App\Models\OperatorUser;
use Illuminate\Support\Facades\DB;

trait SeedsDprFixtures
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createAdminUser(array $overrides = []): AdminUser
    {
        $id = DB::table('user')->insertGetId(array_merge([
            'nama_actor' => 'Test Admin',
            'user_name' => 'admin_test_'.uniqid(),
            'password' => 'secret123',
            'posisi' => 'admin',
            'kode_bagian' => 'INJ',
            'bagian' => 'Injection',
            'divisi' => 'Injection',
        ], $overrides));

        /** @var AdminUser $user */
        $user = AdminUser::query()->findOrFail($id);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createOperatorUser(array $overrides = []): OperatorUser
    {
        $id = DB::table('t_operator')->insertGetId(array_merge([
            'nama_operator' => 'Budi Operator',
            'no_wa' => '08123456789',
            'nik' => 'OP'.substr(uniqid(), -6),
            'jabatan' => 'OPERATOR',
            'password_op' => 'oppass123',
            'divisi' => 'INJECTION',
            'line' => 'A',
            'status' => 1,
            'nik_kanit' => 'KN001',
            'nama_kanit' => 'Marjoko',
        ], $overrides));

        /** @var OperatorUser $operator */
        $operator = OperatorUser::query()->findOrFail($id);

        return $operator;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createProduct(array $overrides = []): int
    {
        return DB::table('t_product')->insertGetId(array_merge([
            'kode_product' => 'KP-'.strtoupper(substr(uniqid(), -6)),
            'nama_product' => 'Cover Mold Test',
            'MomID' => '',
            'MomProduct' => '',
            'AccID' => 'ACC01',
            'AccInv' => 'INV01',
            'kode_proses' => 'INJ',
            'nama_proses' => 'Injection',
            'usage' => 1,
            'cavity' => 2,
            'SPMStd' => 0,
            'sp' => 'Pcs',
            'type' => 'FG',
            'cyt_mc' => 30,
            'cyt_quo' => 28,
            'cyt_mp' => 30,
            'target_jam' => 240,
            'target_shift' => 1920,
            'customer' => 'PT. Indonesia Epson Industry',
            'warna' => 'Black',
            'divisi' => 'Injection',
            'cavity_product' => 2,
            'currency' => 'IDR',
            'cost' => '1',
            'gr_per_pc' => 12.5,
            'runner_per_shots' => 2.5,
            'mtrl_use_kg' => 0.015,
            'mp_standar' => 1,
            'discontinue' => 0,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createBom(int $productId, array $overrides = []): int
    {
        $bomId = DB::table('t_bom')->insertGetId(array_merge([
            'id_product' => $productId,
            'nama_bom' => 'BOM Cover Mold Test',
            'group_bom' => 'INJ',
            'aktif_non_aktif' => null,
            'cyt_mp_bom' => 30,
            'cyt_mc_bom' => 30,
            'alias_bom' => 'BOM-TEST',
            'divisi' => 'Injection',
            'KodeTransfer' => '',
        ], $overrides));

        DB::table('t_bom_detail')->insert([
            'id_product' => $productId,
            'id_bom' => $bomId,
            'id_material' => 0,
            'alias_detail' => '',
        ]);

        return $bomId;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createMachine(array $overrides = []): int
    {
        $namaId = DB::table('t_nama_mesin')->insertGetId([
            'nama_mesin' => 'FANUC ROBOSHOT',
        ]);

        return DB::table('t_no_mesin')->insertGetId(array_merge([
            'no_mesin' => '01',
            'tonnase' => '100',
            'divisi' => 'Injection',
            'aktif' => 1,
            'line' => 'A',
            'id_nama_mesin' => $namaId,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createDefectOrLosstime(array $overrides = []): int
    {
        return DB::table('t_defectdanlosstime')->insertGetId(array_merge([
            'nama' => 'SCRATCH',
            'kategori_defect' => 'Appearance',
            'type' => 'NG',
            'satuan' => 'Pcs',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createCuttingTool(array $overrides = []): int
    {
        return DB::table('cutting_tools')->insertGetId(array_merge([
            'code_group' => 'GRP-A',
            'code' => 'CT-'.strtoupper(substr(uniqid(), -4)),
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function createProductionOp(int $bomId, array $overrides = []): string
    {
        $idProduction = (string) ($overrides['id_production'] ?? ('261015080000'.$bomId.random_int(10, 99)));

        DB::table('t_production_op')->insert(array_merge([
            'id_production' => $idProduction,
            'id_bom' => $bomId,
            'tanggal' => '2026-10-15',
            'shift' => 1,
            'operator' => 'Budi Operator',
            'kanit' => 'Marjoko',
            'group' => 'B',
            'mac' => '',
            'mesin' => 1,
            'proses' => 'INJ',
            'wh' => 7.5,
            'nwt_mp' => 8,
            'nwt_mh' => 8,
            'ot_mp' => 0,
            'ot_mh' => 0,
            'lot_global' => '26101501A',
            'pic' => 'Budi Operator',
            'tanggal_input' => '2026-10-15 15:00:00',
            'ct_mc' => 30,
            'ct_mp' => 30,
            'ct_mc_aktual' => 30,
            'ct_mp_aktual' => 30,
            'target_mc' => 1920,
            'keterangan' => '',
            'lot_material_no' => 'LOT-01',
            'target' => 1920,
            'qty_ok' => 1800,
            'qty_ng' => 20,
            'qty_lt' => 0.5,
            'runner' => 1.5,
            'loss_purge' => 0.5,
            'cavity' => 2,
            'cavity2' => 2,
            'tooling' => 1,
            'nett_prod' => 29,
            'gross_prod' => 32,
            'production_time' => 7.5,
            'customer' => 'PT. Indonesia Epson Industry',
            'cek_kasi' => null,
            'cek_kanit' => null,
            'pic_kasi' => '',
        ], $overrides));

        return $idProduction;
    }
}
