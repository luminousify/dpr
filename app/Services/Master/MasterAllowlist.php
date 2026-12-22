<?php

namespace App\Services\Master;

use InvalidArgumentException;

/**
 * Strict table, primary-key, writable-column, and redirect allowlist registry
 * governing all legacy generic CRUD endpoints (c_new, c_machine,
 * c_production_plan, c_material_transaction, c_runner).
 */
class MasterAllowlist
{
    /**
     * Scope -> table -> primary key column.
     *
     * @var array<string, array<string, string>>
     */
    private const SCOPE_TABLES = [
        'c_new' => [
            't_product' => 'id_product',
            't_no_mesin' => 'id_no_mesin',
            't_nama_mesin' => 'id_nama_mesin',
            't_operator' => 'id_operator',
            't_defectdanlosstime' => 'id',
            'user' => 'id',
            'year_day' => 'id',
            'target_produksi' => 'id',
            'ppm_target' => 'id',
            'f_cost_target' => 'id',
            'master_supply' => 'id',
        ],
        'c_machine' => [
            'machine_use' => 'id_machine_use',
            'total_mp' => 'id_mp',
        ],
        'c_production_plan' => [
            'prod_plan_harian' => 'id',
        ],
        'c_material_transaction' => [
            'material_transaction' => 'id',
        ],
        'c_runner' => [
            'material_transaction' => 'id',
        ],
    ];

    /**
     * Table -> explicitly writable non-PK columns.
     *
     * @var array<string, list<string>>
     */
    private const WRITABLE_COLUMNS = [
        't_product' => [
            'kode_product', 'nama_product', 'MomID', 'MomProduct', 'AccID', 'AccInv',
            'kode_proses', 'nama_proses', 'usage', 'cavity', 'SPMStd', 'sp', 'type',
            'cyt_mc', 'cyt_quo', 'cyt_mp', 'target_jam', 'target_shift', 'customer',
            'warna', 'divisi', 'cavity_product', 'currency', 'cost', 'gr_per_pc',
            'runner_per_shots', 'mtrl_use_kg', 'mp_standar', 'discontinue',
        ],
        't_no_mesin' => ['no_mesin', 'tonnase', 'divisi', 'aktif', 'line', 'id_nama_mesin'],
        't_nama_mesin' => ['nama_mesin'],
        't_operator' => [
            'nama_operator', 'no_wa', 'nik', 'jabatan', 'password_op',
            'divisi', 'line', 'status', 'nik_kanit', 'nama_kanit',
        ],
        't_defectdanlosstime' => ['nama', 'kategori_defect', 'type', 'satuan'],
        'user' => ['nama_actor', 'user_name', 'password', 'posisi', 'kode_bagian', 'bagian', 'divisi'],
        'year_day' => ['tahun', 'bulan', 'tahun_bulan', 'working_day', 'daily_wh', 'total', 'jumlah_mesin'],
        'target_produksi' => ['tahun', 'target_nett', 'target_gross'],
        'ppm_target' => ['tahun', 'ppm_target'],
        'f_cost_target' => ['tahun', 'f_cost_target'],
        'master_supply' => ['kode_product', 'nama_product', 'atas', 'bawah'],
        'machine_use' => [
            'jam_input', 'tanggal', 'group', 'shift', 'man_power', 'jenis_mesin',
            'keterangan', 'running', 'id_bom', 'no_mesin', 'tonnase', 'cavity',
            'ct_std', 'target', 'target_ppic', 'operator', 'ct_running',
            'divisi', 'line', 'send', 'mp_standar',
        ],
        'total_mp' => [
            'tanggal', 'shift', 'line', 'total', 'pic', 'total_tidak_hadir',
            'sisa_mp_hadir', 'keterangan', 'keterangan_sisa',
        ],
        'prod_plan_harian' => [
            'tanggal', 'kode_produk', 'nama_produk', 'material_name', 'prod_qty',
            'no_mesin', 'tonnase', 'ct_mesin', 'jam', 'set_up_material_start',
            'set_up_material_finish', 'set_up_mold_start', 'set_up_mold_finish',
            'set_up_setting_start', 'set_up_start_setting_finish', 'target',
            'masalah', 'pic_tm', 'judgement_qa_finish', 'pic_qa', 'status',
            'group', 'divisi',
        ],
        'material_transaction' => [
            'tanggal', 'no_mesin', 'kode_produk', 'nama_produk', 'material',
            'stock_mtrl', 'kebutuhan_mtrl', 'virgin', 'regrind', 'lot_material',
            'master_batch', 'pic', 'keterangan',
        ],
    ];

    /**
     * Scope -> allowlisted relative redirect actions.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_REDIRECTS = [
        'c_new' => [
            'home',
            'master_product',
            'master_bom',
            'master_mesin',
            'master_op',
            'master_defect',
            'master_user',
            'master_work_days',
            'master_target_produksi',
            'master_target_ppm',
            'master_f_cost',
            'master_supply',
            'cutting_tools',
        ],
        'c_machine' => ['index'],
        'c_production_plan' => ['production_plan'],
        'c_material_transaction' => ['material_transaction_coba', 'material_transaction'],
        'c_runner' => ['runner', 'supply_material'],
    ];

    public static function isAllowedForScope(string $scope, string $table, ?string $pkColumn = null): bool
    {
        if (! isset(self::SCOPE_TABLES[$scope][$table])) {
            return false;
        }

        if ($pkColumn === null) {
            return true;
        }

        return self::SCOPE_TABLES[$scope][$table] === $pkColumn;
    }

    public static function primaryKeyFor(string $scope, string $table): string
    {
        if (! isset(self::SCOPE_TABLES[$scope][$table])) {
            throw new InvalidArgumentException("Table [{$table}] is not allowlisted for scope [{$scope}].");
        }

        return self::SCOPE_TABLES[$scope][$table];
    }

    public static function validateRedirect(string $scope, string $redirect): string
    {
        $clean = ltrim(trim($redirect), '/');

        if (! isset(self::ALLOWED_REDIRECTS[$scope]) || ! in_array($clean, self::ALLOWED_REDIRECTS[$scope], true)) {
            throw new InvalidArgumentException("Redirect [{$redirect}] is not allowlisted for scope [{$scope}].");
        }

        return $clean;
    }

    /**
     * Filters input columns to the explicit table allowlist and sanitizes
     * control characters / surrounding whitespace (preserving CI3 _sanitize_row).
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public static function filterWritableRow(string $table, array $row): array
    {
        if (! isset(self::WRITABLE_COLUMNS[$table])) {
            throw new InvalidArgumentException("Table [{$table}] has no writable column allowlist.");
        }

        $allowed = array_flip(self::WRITABLE_COLUMNS[$table]);
        $filtered = [];

        foreach ($row as $column => $value) {
            if (! isset($allowed[$column])) {
                continue;
            }

            if (is_string($value)) {
                $sanitized = preg_replace('/[\t\r\n\0\x0B]+/', '', $value);
                $filtered[$column] = trim($sanitized ?? $value);
            } else {
                $filtered[$column] = $value;
            }
        }

        return $filtered;
    }
}
