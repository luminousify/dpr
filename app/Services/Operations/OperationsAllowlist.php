<?php

namespace App\Services\Operations;

/**
 * Explicit table/PK/column/redirect allowlists for Operations controllers
 * (C_machine, C_production_plan, C_material_transaction, C_runner).
 */
class OperationsAllowlist
{
    /** @var array<string, string> */
    public const MACHINE_DELETE_TABLES = [
        'machine_use' => 'id_machine_use',
        'total_mp' => 'id_mp',
    ];

    /** @var array<string, list<string>> */
    public const WRITABLE_COLUMNS = [
        'prod_plan_harian' => [
            'tanggal', 'kode_produk', 'nama_produk', 'material_name', 'prod_qty',
            'no_mesin', 'tonnase', 'ct_mesin', 'jam', 'set_up_material_start',
            'set_up_material_finish', 'set_up_mold_start', 'set_up_mold_finish',
            'set_up_setting_start', 'set_up_start_setting_finish', 'target',
            'masalah', 'pic_tm', 'judgement_qa_finish', 'pic_qa', 'status', 'group', 'divisi',
        ],
        'material_transaction' => [
            'tanggal', 'no_mesin', 'kode_produk', 'nama_produk', 'material',
            'stock_mtrl', 'kebutuhan_mtrl', 'virgin', 'regrind', 'lot_material',
            'master_batch', 'pic', 'keterangan',
        ],
        'machine_use' => [
            'tanggal', 'group', 'shift', 'man_power', 'jenis_mesin', 'keterangan',
            'running', 'id_bom', 'no_mesin', 'tonnase', 'cavity', 'ct_std',
            'target', 'target_ppic', 'operator', 'ct_running', 'divisi', 'line',
            'send', 'mp_standar',
        ],
        'total_mp' => [
            'tanggal', 'shift', 'line', 'total', 'pic', 'total_tidak_hadir',
            'sisa_mp_hadir', 'keterangan', 'keterangan_sisa',
        ],
    ];

    /** @var array<string, list<string>> */
    public const ALLOWED_REDIRECTS = [
        'c_production_plan' => ['production_plan'],
        'c_material_transaction' => ['material_transaction', 'material_transaction_coba'],
        'c_runner' => ['runner', 'supply_material'],
    ];

    public static function isAllowedMachineDelete(string $table, string $pkCol): bool
    {
        return isset(self::MACHINE_DELETE_TABLES[$table])
            && self::MACHINE_DELETE_TABLES[$table] === $pkCol;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    public static function filterWritable(string $table, array $raw): array
    {
        $cols = self::WRITABLE_COLUMNS[$table] ?? [];
        $out = [];
        foreach ($cols as $col) {
            if (array_key_exists($col, $raw)) {
                $out[$col] = $raw[$col];
            }
        }

        return $out;
    }

    public static function resolveRedirect(string $prefix, string $redirect): string
    {
        $allowed = self::ALLOWED_REDIRECTS[$prefix] ?? [];
        $target = in_array($redirect, $allowed, true) ? $redirect : ($allowed[0] ?? 'index');

        return "/{$prefix}/{$target}";
    }
}
