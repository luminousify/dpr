<?php

namespace App\Services\Export;

/**
 * Pure row mapper and sorter for DPR Excel (.xlsx) and CSV exports.
 * Preserves the exact 95-column contract (A..CQ) of legacy C_export.
 */
class DprExportMapper
{
    /**
     * @return list<string>
     */
    public static function headers(): array
    {
        return [
            'No.', 'Tanggal', 'Mesin', 'Shift', 'Group Shift', 'Shift Hr', 'W H', 'O T', 'Total LT',
            'Product ID', 'Product Name', 'Matl Lot No', 'Tool', 'OK', 'WIP', 'Target Qty', 'Total Defect',
            'CT Std', 'CT Actual', 'N-Prod', 'G-Prod',
            'NG-Bending', 'NG-Berawan', 'NG-Blackdot', 'NG-Broken', 'NG-Crack', 'NG-Dent', 'NG-Dirty',
            'NG-Discolour', 'NG-Ejector Mark', 'NG-Flash', 'NG-Flow Gate', 'NG-Flow Mark',
            'NG-Foreign Material', 'NG-Gas Burn', 'NG-Gas Mark', 'NG-Gate Bolong', 'NG-Gate Long',
            'NG-Hangus', 'NG-Hike', 'NG-Oil', 'NG-Oversize', 'NG-Pin Plong', 'NG-Pin Seret',
            'NG-Scratch', 'NG-Settingan', 'NG-Short Shoot', 'NG-Silver', 'NG-Sink Mark',
            'NG-Undercut', 'NG-Undersize', 'NG-Void', 'NG-Waving', 'NG-Weld Line',
            'NG-White Dot', 'NG-White Mark',
            'LT-Adjust Parameter', 'LT-Pre Heating Material', 'LT-Cleaning Hopper & Barrel',
            'LT-Set Up Mold', 'LT-Set Up Parameter Machine', 'LT-IPQC Inspection',
            'LT-No Packing', 'LT-No Material', 'LT-Material Problem', 'LT-No Operator',
            'LT-Daily Checklist', 'LT-Overhoule Mold', 'LT-Mold Problem', 'LT-Trial',
            'LT-Machine', 'LT-Hopper Dryer', 'LT-Robot', 'LT-MTC', 'LT-Cooling Tower',
            'LT-Compressor', 'LT-Listrik', 'LT-QC Lolos',
            'Calc DT', 'Delta DT', 'Mach. Use', 'Matl Kg/pcs', '% OT', 'Runner',
            'NG Start Up', 'Loss Purging Matl', 'Set Up Awal', 'Trial',
            'Operator', 'Kanit', 'Customer', 'Keterangan', 'Cutting Tool',
            'Verif. Kanit', 'Verif. Kasi',
        ];
    }

    /**
     * Sorts rows matching legacy C_export ordering: cek_kanit DESC, tanggal ASC, mesin ASC.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    public static function sortRows(array $rows): array
    {
        usort($rows, static function (array $a, array $b): int {
            $aKanit = is_numeric($a['cek_kanit'] ?? null) ? (int) $a['cek_kanit'] : 0;
            $bKanit = is_numeric($b['cek_kanit'] ?? null) ? (int) $b['cek_kanit'] : 0;
            if ($aKanit !== $bKanit) {
                return $bKanit <=> $aKanit;
            }

            $aDate = is_scalar($a['tanggal'] ?? null) ? (string) $a['tanggal'] : '';
            $bDate = is_scalar($b['tanggal'] ?? null) ? (string) $b['tanggal'] : '';
            if ($aDate !== $bDate) {
                return strcmp($aDate, $bDate);
            }

            $aMesin = is_scalar($a['mesin'] ?? null) ? (string) $a['mesin'] : '';
            $bMesin = is_scalar($b['mesin'] ?? null) ? (string) $b['mesin'] : '';

            return strcmp($aMesin, $bMesin);
        });

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return list<mixed>
     */
    public static function mapRow(int $rowIndex, array $item): array
    {
        $nwt = self::num($item['nwt_mp'] ?? 0);
        $ot = self::num($item['ot_mp'] ?? 0);
        $prodTime = self::num($item['production_time'] ?? 0);
        $qtyLt = self::num($item['qty_lt'] ?? 0);
        $calcDt = round(($nwt + $ot) - ($prodTime + $qtyLt), 1);

        $cekKanit = is_numeric($item['cek_kanit'] ?? null) ? (int) $item['cek_kanit'] : 0;
        $cekKasi = is_numeric($item['cek_kasi'] ?? null) ? (int) $item['cek_kasi'] : 0;

        return [
            $rowIndex,
            $item['tanggal'] ?? '',
            $item['mesin'] ?? '',
            $item['shift'] ?? '',
            $item['group'] ?? '',
            $item['nwt_mp'] ?? '',
            $item['production_time'] ?? '',
            $item['ot_mp'] ?? '',
            $item['qty_lt'] ?? '',
            $item['kode_product'] ?? '',
            $item['nama_product'] ?? '',
            $item['lot_global'] ?? '',
            $item['tooling'] ?? '',
            $item['qty_ok'] ?? '',
            '',
            $item['target_mc'] ?? '',
            $item['qty_ng'] ?? '',
            $item['ct_mc'] ?? '',
            $item['ct_mc_aktual'] ?? '',
            $item['nett_prod'] ?? '',
            $item['gross_prod'] ?? '',
            $item['bending'] ?? '',
            $item['berawan'] ?? '',
            $item['blackdot'] ?? '',
            $item['broken'] ?? '',
            $item['crack'] ?? '',
            $item['dent'] ?? '',
            $item['dirty'] ?? '',
            $item['discolour'] ?? '',
            $item['ejector_mark'] ?? '',
            $item['flash'] ?? '',
            $item['flow_gate'] ?? '',
            $item['flow_mark'] ?? '',
            $item['fm'] ?? '',
            $item['gas_burn'] ?? '',
            $item['gas_mark'] ?? '',
            $item['gate_bolong'] ?? '',
            $item['gate_long'] ?? '',
            $item['hangus'] ?? '',
            $item['hike'] ?? '',
            $item['oil'] ?? '',
            $item['oversize'] ?? '',
            $item['pin_plong'] ?? '',
            $item['pin_seret'] ?? '',
            $item['scratch'] ?? '',
            $item['settingan'] ?? '',
            $item['short_shoot'] ?? '',
            $item['silver'] ?? '',
            $item['sink_mark'] ?? '',
            $item['undercut'] ?? '',
            $item['under_size'] ?? '',
            $item['void'] ?? '',
            $item['waving'] ?? '',
            $item['weld_line'] ?? '',
            $item['white_dot'] ?? '',
            $item['white_mark'] ?? '',
            $item['adjust_parameter'] ?? '',
            $item['pre_heating_material'] ?? '',
            $item['cleaning'] ?? '',
            $item['set_up_mold'] ?? '',
            $item['set_up_par_machine'] ?? '',
            $item['ipqc_inspection'] ?? '',
            $item['no_packing'] ?? '',
            $item['no_material'] ?? '',
            $item['material_problem'] ?? '',
            $item['no_operator'] ?? '',
            $item['daily_check_list'] ?? '',
            $item['overhoule_mold'] ?? '',
            $item['mold_problem'] ?? '',
            $item['trial'] ?? '',
            $item['machine'] ?? '',
            $item['hopper_dryer'] ?? '',
            $item['robot'] ?? '',
            $item['mtc'] ?? '',
            $item['cooling_tower'] ?? '',
            $item['compressor'] ?? '',
            $item['listrik'] ?? '',
            $item['qc_lolos'] ?? '',
            $calcDt,
            '',
            $item['mach_use'] ?? '',
            '',
            $item['persen_ot'] ?? '',
            $item['runner'] ?? '',
            '',
            $item['loss_purge'] ?? '',
            '',
            '',
            $item['operator'] ?? '',
            $item['kanit'] ?? '',
            $item['customer'] ?? '',
            $item['keterangan'] ?? '',
            $item['cutting_tools_codes'] ?? '',
            $cekKanit === 1 ? '✓' : '',
            $cekKasi === 1 ? '✓' : '',
        ];
    }

    private static function num(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
