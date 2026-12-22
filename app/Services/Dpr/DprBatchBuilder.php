<?php

namespace App\Services\Dpr;

/**
 * Pure batch-row builder for the DPR write path.
 *
 * Behaviour preserved from CI3 Dpr_batch_builder:
 * - "extra" fields win over fields already present on the row (array_merge order).
 * - t_production_op rows strip transient qty_lt_minutes and coerce qty_lt to float.
 * - non-array / non-scalar entries are skipped defensively.
 */
class DprBatchBuilder
{
    /**
     * Explicit writable columns for t_production_op inserts.
     * Deliberately excludes approval/identity columns (id_production_op, cek_kanit, cek_kasi, pic_kasi).
     *
     * @var list<string>
     */
    public const PRODUCTION_OP_WRITABLE_COLUMNS = [
        'id_production', 'id_bom', 'tanggal', 'shift', 'operator', 'kanit', 'group',
        'mac', 'mesin', 'proses', 'wh', 'nwt_mp', 'nwt_mh', 'ot_mp', 'ot_mh',
        'lot_global', 'pic', 'tanggal_input', 'ct_mc', 'ct_mp', 'ct_mc_aktual',
        'ct_mp_aktual', 'target_mc', 'keterangan', 'lot_material_no', 'target',
        'qty_ok', 'qty_ng', 'qty_lt', 'runner', 'loss_purge', 'cavity', 'cavity2',
        'tooling', 'nett_prod', 'gross_prod', 'production_time', 'customer',
    ];

    /**
     * @param  array<mixed>  $users
     * @param  array<string, mixed>  $extra
     * @return list<array<string, mixed>>
     */
    public static function buildProductionOpRows(array $users, array $extra): array
    {
        $rows = [];
        $allowed = array_flip(self::PRODUCTION_OP_WRITABLE_COLUMNS);

        foreach ($users as $user) {
            if (! is_array($user)) {
                continue;
            }

            unset($user['qty_lt_minutes']);

            if (array_key_exists('qty_lt', $user)) {
                $user['qty_lt'] = is_numeric($user['qty_lt']) ? (float) $user['qty_lt'] : 0.0;
            }

            $filteredUser = array_intersect_key($user, $allowed);
            $filteredExtra = array_intersect_key($extra, $allowed);

            /** @var array<string, mixed> $merged */
            $merged = array_merge($filteredUser, $filteredExtra);
            $rows[] = $merged;
        }

        return $rows;
    }

    /**
     * @param  array<mixed>  $items
     * @param  array<string, mixed>  $extra
     * @return list<array<string, mixed>>
     */
    public static function buildChildRows(array $items, array $extra): array
    {
        $rows = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            /** @var array<string, mixed> $merged */
            $merged = array_merge($item, $extra);
            $rows[] = $merged;
        }

        return $rows;
    }

    /**
     * @param  array<mixed>  $toolIds
     * @return list<array{id_production: string, cutting_tools_id: scalar}>
     */
    public static function buildCuttingToolsRows(array $toolIds, string $idProduction): array
    {
        $rows = [];

        foreach ($toolIds as $toolId) {
            if (! is_scalar($toolId) || (string) $toolId === '') {
                continue;
            }

            $rows[] = [
                'id_production' => $idProduction,
                'cutting_tools_id' => $toolId,
            ];
        }

        return $rows;
    }
}
