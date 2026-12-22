<?php

namespace App\Repositories;

use App\Repositories\Concerns\MapsQueryRows;
use Illuminate\Support\Facades\DB;

class DprRepository
{
    use MapsQueryRows;

    private const PRODUCTION_PIVOT_SELECT = "
        SELECT q.*, w.line,
            SUM(CASE WHEN e.nama = 'BENDING' THEN e.qty END) AS bending,
            SUM(CASE WHEN e.nama = 'BERAWAN' THEN e.qty END) AS berawan,
            SUM(CASE WHEN e.nama = 'BLACKDOT' THEN e.qty END) AS blackdot,
            SUM(CASE WHEN e.nama = 'BROKEN' THEN e.qty END) AS broken,
            SUM(CASE WHEN e.nama = 'CRACK' THEN e.qty END) AS crack,
            SUM(CASE WHEN e.nama = 'DENT' THEN e.qty END) AS dent,
            SUM(CASE WHEN e.nama = 'DIRTY' THEN e.qty END) AS dirty,
            SUM(CASE WHEN e.nama = 'DISCOLOUR' THEN e.qty END) AS discolour,
            SUM(CASE WHEN e.nama = 'EJECTOR MARK' THEN e.qty END) AS ejector_mark,
            SUM(CASE WHEN e.nama = 'FLASH' THEN e.qty END) AS flash,
            SUM(CASE WHEN e.nama = 'FLOW GATE' THEN e.qty END) AS flow_gate,
            SUM(CASE WHEN e.nama = 'FLOW MARK' THEN e.qty END) AS flow_mark,
            SUM(CASE WHEN e.nama = 'FOREIGN MATERIAL' THEN e.qty END) AS fm,
            SUM(CASE WHEN e.nama = 'GAS BURN' THEN e.qty END) AS gas_burn,
            SUM(CASE WHEN e.nama = 'GAS MARK' THEN e.qty END) AS gas_mark,
            SUM(CASE WHEN e.nama = 'GATE BOLONG' THEN e.qty END) AS gate_bolong,
            SUM(CASE WHEN e.nama = 'GATE LONG' THEN e.qty END) AS gate_long,
            SUM(CASE WHEN e.nama = 'HANGUS' THEN e.qty END) AS hangus,
            SUM(CASE WHEN e.nama = 'HIKE' THEN e.qty END) AS hike,
            SUM(CASE WHEN e.nama = 'OIL' THEN e.qty END) AS oil,
            SUM(CASE WHEN e.nama = 'OVERSIZE' THEN e.qty END) AS oversize,
            SUM(CASE WHEN e.nama = 'PIN PLONG' THEN e.qty END) AS pin_plong,
            SUM(CASE WHEN e.nama = 'PIN SERET' THEN e.qty END) AS pin_seret,
            SUM(CASE WHEN e.nama = 'SCRATCH' THEN e.qty END) AS scratch,
            SUM(CASE WHEN e.nama = 'SETTINGAN' THEN e.qty END) AS settingan,
            SUM(CASE WHEN e.nama = 'SHORT SHOOT' THEN e.qty END) AS short_shoot,
            SUM(CASE WHEN e.nama = 'SILVER' THEN e.qty END) AS silver,
            SUM(CASE WHEN e.nama = 'SINK MARK' THEN e.qty END) AS sink_mark,
            SUM(CASE WHEN e.nama = 'UNDERCUT' THEN e.qty END) AS undercut,
            SUM(CASE WHEN e.nama = 'UNDERSIZE' THEN e.qty END) AS under_size,
            SUM(CASE WHEN e.nama = 'VOID' THEN e.qty END) AS void,
            SUM(CASE WHEN e.nama = 'WAVING' THEN e.qty END) AS waving,
            SUM(CASE WHEN e.nama = 'WELD LINE' THEN e.qty END) AS weld_line,
            SUM(CASE WHEN e.nama = 'WHITE DOT' THEN e.qty END) AS white_dot,
            SUM(CASE WHEN e.nama = 'WHITE MARK' THEN e.qty END) AS white_mark,
            ROUND(SUM(CASE WHEN e.nama = 'ADJUST PARAMETER' THEN e.qty END), 2) AS adjust_parameter,
            ROUND(SUM(CASE WHEN e.nama = 'PRE HEATING MATERIAL' THEN e.qty END), 2) AS pre_heating_material,
            ROUND(SUM(CASE WHEN e.nama = 'CLEANING HOPPER & BARREL' THEN e.qty END), 2) AS cleaning,
            ROUND(SUM(CASE WHEN e.nama = 'SET UP MOLD' THEN e.qty END), 2) AS set_up_mold,
            ROUND(SUM(CASE WHEN e.nama = 'SET UP PARAMETER MACHINE' THEN e.qty END), 2) AS set_up_par_machine,
            ROUND(SUM(CASE WHEN e.nama = 'IPQC INSPECTION' THEN e.qty END), 2) AS ipqc_inspection,
            ROUND(SUM(CASE WHEN e.nama = 'NO PACKING' THEN e.qty END), 2) AS no_packing,
            ROUND(SUM(CASE WHEN e.nama = 'NO MATERIAL' THEN e.qty END), 2) AS no_material,
            ROUND(SUM(CASE WHEN e.nama = 'MATERIAL PROBLEM' THEN e.qty END), 2) AS material_problem,
            ROUND(SUM(CASE WHEN e.nama = 'NO OPERATOR' THEN e.qty END), 2) AS no_operator,
            ROUND(SUM(CASE WHEN e.nama = 'DAILY CHECK LIST' THEN e.qty END), 2) AS daily_check_list,
            ROUND(SUM(CASE WHEN e.nama = 'OVERHOULE MOLD' THEN e.qty END), 2) AS overhoule_mold,
            ROUND(SUM(CASE WHEN e.nama = 'MOLD PROBLEM' THEN e.qty END), 2) AS mold_problem,
            ROUND(SUM(CASE WHEN e.nama = 'TRIAL' THEN e.qty END), 2) AS trial,
            ROUND(SUM(CASE WHEN e.nama = 'MACHINE' THEN e.qty END), 2) AS machine,
            ROUND(SUM(CASE WHEN e.nama = 'HOPPER DRYER' THEN e.qty END), 2) AS hopper_dryer,
            ROUND(SUM(CASE WHEN e.nama = 'ROBOT' THEN e.qty END), 2) AS robot,
            ROUND(SUM(CASE WHEN e.nama = 'MTC' THEN e.qty END), 2) AS mtc,
            ROUND(SUM(CASE WHEN e.nama = 'COOLING TOWER' THEN e.qty END), 2) AS cooling_tower,
            ROUND(SUM(CASE WHEN e.nama = 'COMPRESSOR' THEN e.qty END), 2) AS compressor,
            ROUND(SUM(CASE WHEN e.nama = 'LISTRIK' THEN e.qty END), 2) AS listrik,
            ROUND(SUM(CASE WHEN e.nama = 'QC LOLOS' THEN e.qty END), 2) AS qc_lolos,
            ROUND(SUM(
                CASE
                    WHEN COALESCE(q.nwt_mp, 0) > 0 THEN q.production_time / q.nwt_mp
                    WHEN COALESCE(q.ot_mp, 0) > 0 THEN q.production_time / q.ot_mp
                    ELSE 0
                END
            ) * 100, 2) AS mach_use,
            ROUND(SUM(
                CASE
                    WHEN COALESCE(q.nwt_mp, 0) > 0 THEN q.ot_mp / q.nwt_mp
                    ELSE 0
                END
            ) * 100, 2) AS persen_ot,
            GROUP_CONCAT(DISTINCT ct.cutting_tools_id) AS cutting_tools_ids,
            GROUP_CONCAT(DISTINCT cts.code) AS cutting_tools_codes
        FROM v_production_op AS q
        LEFT JOIN t_operator AS w ON q.kanit = w.nama_operator
        LEFT JOIN t_production_op_dl AS e ON q.id_production = e.id_production
        LEFT JOIN t_production_op_cutting_tools_usage AS ct ON q.id_production = ct.id_production
        LEFT JOIN cutting_tools AS cts ON ct.cutting_tools_id = cts.id
    ";

    /**
     * @return list<array<string, mixed>>
     */
    public function listProductionPivot(
        string $dari,
        string $sampai,
        string $shift,
        ?string $kanitScope = null,
    ): array {
        $where = ['q.tanggal BETWEEN ? AND ?'];
        $bindings = [$dari, $sampai];

        if ($kanitScope !== null && $kanitScope !== '') {
            $where[] = 'q.kanit = ?';
            $bindings[] = $kanitScope;
        }

        if ($shift !== '' && $shift !== 'All') {
            $where[] = 'q.shift = ?';
            $bindings[] = $shift;
        }

        $orderBy = $kanitScope !== null && $kanitScope !== ''
            ? 'ORDER BY q.cek_kanit DESC, q.tanggal ASC, q.mesin ASC'
            : 'ORDER BY q.cek_kanit DESC, q.kanit ASC, q.tanggal ASC, q.mesin ASC';

        $sql = self::PRODUCTION_PIVOT_SELECT
            .' WHERE '.implode(' AND ', $where)
            .' GROUP BY q.id_production '
            .$orderBy;

        return $this->mapRows(DB::select($sql, $bindings));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listVerifKasiRows(string $dari, string $sampai, string $shift): array
    {
        $where = ['q.tanggal BETWEEN ? AND ?', 'q.gross_prod > q.ct_mc'];
        $bindings = [$dari, $sampai];

        if ($shift !== '' && $shift !== 'All') {
            $where[] = 'q.shift = ?';
            $bindings[] = $shift;
        }

        $sql = 'SELECT * FROM v_production_op AS q WHERE '.implode(' AND ', $where)
            .' ORDER BY q.cek_kanit DESC, q.kanit ASC, q.tanggal ASC, q.mesin ASC';

        return $this->mapRows(DB::select($sql, $bindings));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listVerifKanitSummary(string $dari, string $sampai, string $shift): array
    {
        $shiftClause = ($shift !== '' && $shift !== 'All') ? ' AND q.shift = ?' : '';
        $bindings = [$dari, $sampai];
        if ($shiftClause !== '') {
            $bindings[] = $shift;
        }
        $bindings[] = $dari;
        $bindings[] = $sampai;
        if ($shiftClause !== '') {
            $bindings[] = $shift;
        }
        $bindings[] = $dari;
        $bindings[] = $sampai;
        if ($shiftClause !== '') {
            $bindings[] = $shift;
        }

        $sql = "
            SELECT
                qq.tanggal,
                qq.kanit,
                qq.shift,
                SUM(qq.total_sudah_verif) AS total_verif,
                SUM(qq.total_belum_verif) AS total_belum_verif,
                SUM(qq.total_sudah_verif + qq.total_belum_verif) AS total_keseluruhan,
                SUM(qq.target_dpr) AS target_dpr
            FROM (
                SELECT q.tanggal, q.shift, q.kanit, COUNT(q.id_production_op) AS total_sudah_verif, 0 AS total_belum_verif, 0 AS target_dpr
                FROM t_production_op AS q
                WHERE (q.tanggal BETWEEN ? AND ?) AND q.cek_kanit = 1 {$shiftClause}
                GROUP BY q.kanit
                UNION ALL
                SELECT q.tanggal, q.shift, q.kanit, 0 AS total_sudah_verif, COUNT(q.id_production_op) AS total_belum_verif, 0 AS target_dpr
                FROM t_production_op AS q
                WHERE (q.tanggal BETWEEN ? AND ?) AND q.cek_kanit IS NULL {$shiftClause}
                GROUP BY q.kanit
                UNION ALL
                SELECT q.tanggal, q.shift, q.`group` AS kanit, 0 AS total_sudah_verif, 0 AS total_belum_verif, COUNT(q.id_machine_use) AS target_dpr
                FROM machine_use AS q
                WHERE (q.tanggal BETWEEN ? AND ?) AND q.running = 1 {$shiftClause}
                GROUP BY q.`group`
            ) AS qq
            GROUP BY qq.kanit
            ORDER BY SUM(qq.total_sudah_verif) DESC, qq.shift ASC
        ";

        return $this->mapRows(DB::select($sql, $bindings));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listVerifKasiSummary(string $dari, string $sampai): array
    {
        return $this->mapRows(DB::select(
            'SELECT q.tanggal, q.shift, COUNT(q.id_production) AS total_dpr, COUNT(q.cek_kasi) AS total_cek_kasi, q.pic_kasi
             FROM v_production_op AS q
             WHERE q.tanggal BETWEEN ? AND ?
             GROUP BY q.shift',
            [$dari, $sampai],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listOperatorsByRole(string $jabatan): array
    {
        return $this->mapRows(
            DB::table('t_operator')
                ->select(['id_operator', 'nik', 'nama_operator', 'jabatan', 'divisi', 'nama_kanit', 'line', 'status'])
                ->where('jabatan', $jabatan)
                ->groupBy('nama_operator')
                ->orderBy('nama_operator')
                ->get()
                ->all(),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProductionOp(string $idProduction, array $data): int
    {
        return DB::table('t_production_op')
            ->where('id_production', $idProduction)
            ->update($data);
    }

    public function verifyKanitById(int $idProductionOp): int
    {
        return DB::table('t_production_op')
            ->where('id_production_op', $idProductionOp)
            ->update(['cek_kanit' => 1]);
    }

    public function verifyKasiByDateShift(string $tanggal, string $shift, string $picKasi): int
    {
        return DB::table('t_production_op')
            ->where('tanggal', $tanggal)
            ->where('shift', $shift)
            ->update([
                'cek_kasi' => 1,
                'pic_kasi' => $picKasi,
            ]);
    }

    /**
     * @param  list<int|string>  $cuttingToolIds
     */
    public function syncCuttingTools(string $idProduction, array $cuttingToolIds): void
    {
        DB::transaction(function () use ($idProduction, $cuttingToolIds): void {
            DB::table('t_production_op_cutting_tools_usage')
                ->where('id_production', $idProduction)
                ->delete();

            $rows = [];
            foreach ($cuttingToolIds as $toolId) {
                if ((string) $toolId === '') {
                    continue;
                }
                $rows[] = [
                    'id_production' => $idProduction,
                    'cutting_tools_id' => $toolId,
                ];
            }

            if ($rows !== []) {
                DB::table('t_production_op_cutting_tools_usage')->insert($rows);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function insertDetailDl(array $row): int
    {
        return DB::table('t_production_op_dl')->insertGetId($row);
    }

    public function deleteDetailDlAndRecalculate(int $idDl, string $idProduction, string $type): float
    {
        $qtyColumn = $type === 'NG' ? 'qty_ng' : 'qty_lt';

        return DB::transaction(function () use ($idDl, $idProduction, $type, $qtyColumn): float {
            DB::table('t_production_op_dl')->where('id_DL', $idDl)->delete();

            $sum = DB::table('t_production_op_dl')
                ->where('id_production', $idProduction)
                ->where('type', $type)
                ->sum('qty');

            $total = (float) $sum;

            DB::table('t_production_op')
                ->where('id_production', $idProduction)
                ->update([$qtyColumn => $total]);

            return $total;
        });
    }

    public function deleteProductionCascade(string $idProduction): void
    {
        DB::transaction(function () use ($idProduction): void {
            DB::table('t_production_op')->where('id_production', $idProduction)->delete();
            DB::table('t_production_op_dl')->where('id_production', $idProduction)->delete();
            DB::table('t_production_op_release')->where('id_production', $idProduction)->delete();
            DB::table('t_production_op_cutting_tools_usage')->where('id_production', $idProduction)->delete();
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listDailyNgReport(string $date): array
    {
        $ts = strtotime($date) ?: time();
        $formatted = date('Y-m-d', $ts);
        $altDate = date('Y', $ts).'-'.(int) date('m', $ts).'-'.(int) date('d', $ts);

        return $this->mapRows(DB::select(
            "SELECT
                b.kp_pr AS kode_product,
                b.np_pr AS nama_product,
                tp.sp AS unit,
                dl.nama AS ng_type,
                p.mesin,
                SUM(dl.qty) AS qty_ng
            FROM t_production_op p
            JOIN select_bom b ON b.id_bom = p.id_bom
            LEFT JOIN t_product tp ON tp.kode_product = b.kp_pr
            LEFT JOIN t_production_op_dl dl ON dl.id_production = p.id_production AND dl.type = 'NG'
            WHERE (p.tanggal = ? OR p.tanggal = ?)
              AND dl.qty > 0
            GROUP BY p.id_production, b.kp_pr, b.np_pr, tp.sp, dl.nama, p.mesin
            ORDER BY p.mesin, b.kp_pr, dl.nama",
            [$formatted, $altDate],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMonthlyNgReport(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            "SELECT
                sub.kode_product,
                sub.nama_product,
                sub.unit,
                sub.mesin,
                GROUP_CONCAT(
                    CONCAT(sub.ng_type, ': ', sub.qty_type_total)
                    ORDER BY sub.ng_type
                    SEPARATOR ', '
                ) AS keterangan,
                SUM(sub.qty_type_total) AS qty_ng
            FROM (
                SELECT
                    b.kp_pr AS kode_product,
                    b.np_pr AS nama_product,
                    tp.sp AS unit,
                    p.mesin,
                    dl.nama AS ng_type,
                    SUM(dl.qty) AS qty_type_total
                FROM t_production_op p
                JOIN select_bom b ON b.id_bom = p.id_bom
                LEFT JOIN t_product tp ON tp.kode_product = b.kp_pr
                LEFT JOIN t_production_op_dl dl ON dl.id_production = p.id_production AND dl.type = 'NG'
                WHERE YEAR(p.tanggal) = ?
                  AND MONTH(p.tanggal) = ?
                  AND dl.qty > 0
                GROUP BY b.kp_pr, b.np_pr, tp.sp, p.mesin, dl.nama
            ) AS sub
            GROUP BY sub.kode_product, sub.nama_product, sub.unit, sub.mesin
            ORDER BY sub.mesin, sub.kode_product",
            [$year, $month],
        ));
    }

    public function findBomIdByProductCode(string $productCode): ?int
    {
        $clean = str_replace('.', '', trim($productCode));
        $row = DB::table('select_bom')->select('id_bom')->where('kp_pr', $clean)->first();
        if ($row !== null && is_numeric($row->id_bom ?? null)) {
            return (int) $row->id_bom;
        }

        $exact = DB::table('select_bom')->select('id_bom')->where('kp_pr', trim($productCode))->first();
        if ($exact !== null && is_numeric($exact->id_bom ?? null)) {
            return (int) $exact->id_bom;
        }

        return null;
    }

    public function findProductIdByCode(string $productCode): ?int
    {
        $clean = str_replace('.', '', trim($productCode));
        $row = DB::table('t_product')->select('id_product')->where('kode_product', $clean)->first();
        if ($row !== null && is_numeric($row->id_product ?? null)) {
            return (int) $row->id_product;
        }

        $exact = DB::table('t_product')->select('id_product')->where('kode_product', trim($productCode))->first();
        if ($exact !== null && is_numeric($exact->id_product ?? null)) {
            return (int) $exact->id_product;
        }

        return null;
    }

    public function findCuttingToolIdByCode(string $code): ?int
    {
        $row = DB::table('cutting_tools')->select('id')->where('code', trim($code))->first();

        return $row !== null && is_numeric($row->id ?? null) ? (int) $row->id : null;
    }

    /**
     * @param  array<string, mixed>  $productionRow
     * @param  list<array<string, mixed>>  $dlRows
     * @param  list<array<string, mixed>>  $cuttingToolRows
     * @param  array<string, mixed>|null  $releaseRow
     */
    public function insertImportedProductionBundle(
        array $productionRow,
        array $dlRows,
        array $cuttingToolRows,
        ?array $releaseRow,
    ): void {
        DB::transaction(function () use ($productionRow, $dlRows, $cuttingToolRows, $releaseRow): void {
            DB::table('t_production_op')->insert($productionRow);

            if ($dlRows !== []) {
                DB::table('t_production_op_dl')->insert($dlRows);
            }

            if ($cuttingToolRows !== []) {
                DB::table('t_production_op_cutting_tools_usage')->insert($cuttingToolRows);
            }

            if ($releaseRow !== null) {
                DB::table('t_production_op_release')->insert($releaseRow);
            }
        });
    }
}
