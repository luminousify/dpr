<?php

namespace App\Repositories;

use App\Repositories\Concerns\MapsQueryRows;
use Illuminate\Support\Facades\DB;

class ReportRepository
{
    use MapsQueryRows;

    /** @var array<string, string> */
    private const ALLOWED_METRIC_COLUMNS = [
        'qty_ok' => 'qty_ok',
        'qty_ng' => 'qty_ng',
        'qty_lt' => 'qty_lt',
        'target_mc' => 'target_mc',
        'production_time' => 'production_time',
        'nwt_mp' => 'nwt_mp',
        'ot_mp' => 'ot_mp',
        'runner' => 'runner',
        'loss_purge' => 'loss_purge',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function productionSummaryByMonth(int $year, int $month, string $metric): array
    {
        $col = self::ALLOWED_METRIC_COLUMNS[$metric] ?? 'qty_ok';

        return $this->mapRows(DB::select(
            "SELECT DATE_FORMAT(tanggal, '%Y-%m-%d') AS label,
                    kode_product, nama_product, customer,
                    SUM({$col}) AS total_value,
                    SUM(qty_ok) AS total_ok,
                    SUM(qty_ng) AS total_ng,
                    ROUND(SUM(qty_lt), 2) AS total_lt
             FROM v_production_op
             WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             GROUP BY tanggal, kode_product, nama_product, customer
             ORDER BY tanggal ASC",
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productionSummaryByYear(int $year, string $metric): array
    {
        $col = self::ALLOWED_METRIC_COLUMNS[$metric] ?? 'qty_ok';

        return $this->mapRows(DB::select(
            "SELECT MONTH(tanggal) AS bulan,
                    DATE_FORMAT(MIN(tanggal), '%b') AS label,
                    SUM({$col}) AS total_value,
                    SUM(qty_ok) AS total_ok,
                    SUM(qty_ng) AS total_ng,
                    ROUND(SUM(qty_lt), 2) AS total_lt
             FROM v_production_op
             WHERE YEAR(tanggal) = ?
             GROUP BY MONTH(tanggal)
             ORDER BY bulan ASC",
            [$year],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productionSummaryByCustomer(int $year, int $month, string $metric): array
    {
        $col = self::ALLOWED_METRIC_COLUMNS[$metric] ?? 'qty_ok';

        return $this->mapRows(DB::select(
            "SELECT COALESCE(NULLIF(customer, ''), 'Unknown') AS label,
                    SUM({$col}) AS total_value,
                    SUM(qty_ok) AS total_ok,
                    SUM(qty_ng) AS total_ng,
                    ROUND(SUM(qty_lt), 2) AS total_lt
             FROM v_production_op
             WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             GROUP BY customer
             ORDER BY total_value DESC",
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productivityMonthly(int $year): array
    {
        return $this->mapRows(DB::select(
            'SELECT * FROM productivity_by_month WHERE tahun = ? ORDER BY bulan ASC',
            [$year],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productivityQuartal(int $year, int $quartal = 1): array
    {
        $view = match ($quartal) {
            2 => 'productivity_by_month_q2',
            3 => 'productivity_by_month_q3',
            default => 'productivity_by_month_q1',
        };

        return $this->mapRows(DB::select(
            "SELECT * FROM {$view} WHERE tahun = ? ORDER BY bulan ASC",
            [$year],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function annualProductivity(): array
    {
        return $this->mapRows(DB::select(
            'SELECT * FROM productivity_by_month_year ORDER BY tahun ASC',
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productivityDetailByYear(int $year): array
    {
        return $this->mapRows(DB::select(
            'SELECT * FROM productivity_by_month_detail WHERE tahun = ? ORDER BY bulan ASC',
            [$year],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productivityByPartByMonth(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT kode_product, nama_product,
                    SUM(qty_ok) AS total_ok,
                    SUM(qty_ng) AS total_ng,
                    ROUND(AVG(nett_prod), 2) AS avg_nett,
                    ROUND(AVG(gross_prod), 2) AS avg_gross
             FROM v_production_op
             WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             GROUP BY kode_product, nama_product
             ORDER BY total_ok DESC',
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productivityByPartMachineMonth(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT * FROM v_productivity_detail_bypart_bymesin_bymonth
             WHERE tahun = ? AND bulan = ?
             ORDER BY kode_product ASC, mesin ASC',
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function summaryProdByPart(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT * FROM v_summary_prod_by_part
             WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             ORDER BY tanggal ASC',
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function worstGrossNett(int $year, int $month, string $column = 'nett_prod'): array
    {
        $col = $column === 'gross_prod' ? 'gross_prod' : 'nett_prod';

        return $this->mapRows(DB::select(
            "SELECT kode_product, nama_product,
                    ROUND(AVG(ct_mc), 2) AS ct_std,
                    ROUND(AVG({$col}), 2) AS avg_ct,
                    SUM(qty_ok) AS total_ok
             FROM v_production_op
             WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ? AND {$col} > 0
             GROUP BY kode_product, nama_product
             ORDER BY avg_ct DESC
             LIMIT 20",
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function detailByPartAndMonth(string $kodeProduct, int $month, int $year): array
    {
        return $this->mapRows(DB::select(
            'SELECT id_production, tanggal, shift, mesin, kode_product, nama_product,
                    ct_mc, ct_mc_aktual, nett_prod, gross_prod, qty_ok, qty_ng, qty_lt, operator, kanit
             FROM v_production_op
             WHERE kode_product = ? AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?
             ORDER BY tanggal ASC, shift ASC',
            [$kodeProduct, $month, $year],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function sevenData(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT DATE_FORMAT(tanggal, "%Y-%m-%d") AS label,
                    SUM(qty_ok) AS qty_ok,
                    SUM(qty_ng) AS qty_ng,
                    ROUND(SUM(qty_lt), 2) AS qty_lt,
                    ROUND(SUM(production_time), 2) AS production_time,
                    ROUND(SUM(nwt_mp), 2) AS nwt_mp,
                    ROUND(SUM(ot_mp), 2) AS ot_mp,
                    ROUND(SUM(runner), 2) AS runner
             FROM v_production_op
             WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             GROUP BY tanggal
             ORDER BY tanggal ASC',
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productionPpmByYear(int $year): array
    {
        return $this->mapRows(DB::select(
            'SELECT MONTH(tanggal) AS bulan,
                    SUM(qty_ok) AS total_ok,
                    SUM(qty_ng) AS total_ng,
                    ROUND(CASE WHEN SUM(qty_ok + qty_ng) > 0 THEN (SUM(qty_ng) / SUM(qty_ok + qty_ng)) * 1000000 ELSE 0 END, 2) AS ppm
             FROM v_production_op
             WHERE YEAR(tanggal) = ?
             GROUP BY MONTH(tanggal)
             ORDER BY bulan ASC',
            [$year],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function ppmDetail(int $year): array
    {
        return $this->mapRows(DB::select(
            'SELECT * FROM ppm_detail WHERE tahun = ? ORDER BY kode_product ASC',
            [$year],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function worstDefectByPpm(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT kode_product, nama_product,
                    SUM(qty_ok) AS total_ok,
                    SUM(qty_ng) AS total_ng,
                    ROUND(CASE WHEN SUM(qty_ok + qty_ng) > 0 THEN (SUM(qty_ng) / SUM(qty_ok + qty_ng)) * 1000000 ELSE 0 END, 2) AS ppm
             FROM v_production_op
             WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             GROUP BY kode_product, nama_product
             HAVING total_ng > 0
             ORDER BY ppm DESC
             LIMIT 25',
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function machineEfficiency(int $year): array
    {
        return $this->mapRows(DB::select(
            'SELECT * FROM eff_mesin_rekap_rev1 WHERE tahun = ? ORDER BY bulan ASC',
            [$year],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function defectSummary(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            "SELECT dl.kategori, dl.nama, SUM(dl.qty) AS total_ng
             FROM t_production_op p
             JOIN t_production_op_dl dl ON dl.id_production = p.id_production AND dl.type = 'NG'
             WHERE YEAR(p.tanggal) = ? AND MONTH(p.tanggal) = ?
             GROUP BY dl.kategori, dl.nama
             ORDER BY total_ng DESC",
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function defectDetailByCategory(string $kategori, int $month, int $year): array
    {
        return $this->mapRows(DB::select(
            "SELECT p.tanggal, p.mesin, p.shift, b.kp_pr AS kode_product, b.np_pr AS nama_product, dl.nama, dl.kategori, dl.qty
             FROM t_production_op p
             JOIN select_bom b ON b.id_bom = p.id_bom
             JOIN t_production_op_dl dl ON dl.id_production = p.id_production AND dl.type = 'NG'
             WHERE dl.kategori = ? AND MONTH(p.tanggal) = ? AND YEAR(p.tanggal) = ?
             ORDER BY p.tanggal ASC",
            [$kategori, $month, $year],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function defectDetailByProduct(string $kodeProduct, int $year, ?int $month = null): array
    {
        $sql = "SELECT p.tanggal, p.mesin, p.shift, b.kp_pr AS kode_product, b.np_pr AS nama_product, dl.nama, dl.kategori, dl.qty
                FROM t_production_op p
                JOIN select_bom b ON b.id_bom = p.id_bom
                JOIN t_production_op_dl dl ON dl.id_production = p.id_production AND dl.type = 'NG'
                WHERE b.kp_pr = ? AND YEAR(p.tanggal) = ?";
        $bindings = [$kodeProduct, $year];

        if ($month !== null && $month >= 1 && $month <= 12) {
            $sql .= ' AND MONTH(p.tanggal) = ?';
            $bindings[] = $month;
        }

        $sql .= ' ORDER BY p.tanggal ASC';

        return $this->mapRows(DB::select($sql, $bindings));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function defectDetailByName(string $nama, int $month, int $year): array
    {
        return $this->mapRows(DB::select(
            "SELECT p.tanggal, p.mesin, p.shift, b.kp_pr AS kode_product, b.np_pr AS nama_product, dl.nama, dl.kategori, dl.qty
             FROM t_production_op p
             JOIN select_bom b ON b.id_bom = p.id_bom
             JOIN t_production_op_dl dl ON dl.id_production = p.id_production AND dl.type = 'NG'
             WHERE dl.nama = ? AND MONTH(p.tanggal) = ? AND YEAR(p.tanggal) = ?
             ORDER BY p.tanggal ASC",
            [$nama, $month, $year],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function losstimeSummary(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            "SELECT dl.kategori, dl.nama, ROUND(SUM(dl.qty), 2) AS total_lt
             FROM t_production_op p
             JOIN t_production_op_dl dl ON dl.id_production = p.id_production AND dl.type = 'LT'
             WHERE YEAR(p.tanggal) = ? AND MONTH(p.tanggal) = ?
             GROUP BY dl.kategori, dl.nama
             ORDER BY total_lt DESC",
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function losstimeDetail(
        ?string $kategori,
        ?string $kodeProduct,
        ?string $nama,
        int $month,
        int $year,
    ): array {
        $where = ['MONTH(p.tanggal) = ?', 'YEAR(p.tanggal) = ?'];
        $bindings = [$month, $year];

        if ($kategori !== null && $kategori !== '') {
            $where[] = 'dl.kategori = ?';
            $bindings[] = $kategori;
        }
        if ($kodeProduct !== null && $kodeProduct !== '') {
            $where[] = 'b.kp_pr = ?';
            $bindings[] = $kodeProduct;
        }
        if ($nama !== null && $nama !== '') {
            $where[] = 'dl.nama = ?';
            $bindings[] = $nama;
        }

        return $this->mapRows(DB::select(
            "SELECT p.tanggal, p.mesin, p.shift, b.kp_pr AS kode_product, b.np_pr AS nama_product, dl.nama, dl.kategori, dl.qty
             FROM t_production_op p
             JOIN select_bom b ON b.id_bom = p.id_bom
             JOIN t_production_op_dl dl ON dl.id_production = p.id_production AND dl.type = 'LT'
             WHERE ".implode(' AND ', $where).'
             ORDER BY p.tanggal ASC',
            $bindings,
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function kanitPerformance(string $dari, string $sampai): array
    {
        return $this->mapRows(DB::select(
            'SELECT kanit,
                    COUNT(id_production) AS total_dpr,
                    SUM(qty_ok) AS total_ok,
                    SUM(qty_ng) AS total_ng,
                    ROUND(SUM(qty_lt), 2) AS total_lt,
                    ROUND(AVG(nett_prod), 2) AS avg_nett,
                    ROUND(AVG(gross_prod), 2) AS avg_gross
             FROM v_production_op
             WHERE tanggal BETWEEN ? AND ?
             GROUP BY kanit
             ORDER BY total_ok DESC',
            [$dari, $sampai],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function kanitDetailDl(string $dari, string $sampai, string $kanit, string $type): array
    {
        return $this->mapRows(DB::select(
            'SELECT p.tanggal, p.mesin, p.shift, p.kanit, b.kp_pr AS kode_product, b.np_pr AS nama_product, dl.nama, dl.kategori, dl.qty
             FROM t_production_op p
             JOIN select_bom b ON b.id_bom = p.id_bom
             JOIN t_production_op_dl dl ON dl.id_production = p.id_production AND dl.type = ?
             WHERE (p.tanggal BETWEEN ? AND ?) AND p.kanit = ?
             ORDER BY p.tanggal ASC',
            [strtoupper($type), $dari, $sampai, $kanit],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function accountingSummary(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT kode_product, nama_product, customer,
                    SUM(qty_ok) AS total_ok,
                    SUM(qty_ng) AS total_ng,
                    ROUND(SUM(runner), 2) AS total_runner,
                    ROUND(SUM(loss_purge), 2) AS total_loss_purge,
                    ROUND(SUM(production_time), 2) AS total_wh
             FROM v_production_op
             WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             GROUP BY kode_product, nama_product, customer
             ORDER BY customer ASC, kode_product ASC',
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function qtyByCustomer(int $year, ?int $month = null): array
    {
        $sql = "SELECT COALESCE(NULLIF(customer, ''), 'Unknown') AS customer,
                       SUM(qty_ok) AS total_ok,
                       SUM(qty_ng) AS total_ng,
                       ROUND(SUM(qty_lt), 2) AS total_lt
                FROM v_production_op
                WHERE YEAR(tanggal) = ?";
        $bindings = [$year];

        if ($month !== null && $month >= 1 && $month <= 12) {
            $sql .= ' AND MONTH(tanggal) = ?';
            $bindings[] = $month;
        }

        $sql .= ' GROUP BY customer ORDER BY total_ok DESC';

        return $this->mapRows(DB::select($sql, $bindings));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function cycleTimeSummary(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT kode_product, nama_product, mesin,
                    ROUND(AVG(ct_mc), 2) AS ct_std,
                    ROUND(AVG(ct_mc_aktual), 2) AS ct_aktual,
                    ROUND(AVG(ct_mc_aktual - ct_mc), 2) AS delta_ct,
                    COUNT(id_production) AS total_runs
             FROM v_production_op
             WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             GROUP BY kode_product, nama_product, mesin
             ORDER BY delta_ct DESC',
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function cuttingToolReport(string $dari, string $sampai): array
    {
        return $this->mapRows(DB::select(
            'SELECT ct.id, ct.code, ct.code_group,
                    COUNT(u.id_production) AS usage_count,
                    SUM(p.qty_ok) AS total_ok,
                    SUM(p.qty_ng) AS total_ng
             FROM cutting_tools ct
             LEFT JOIN t_production_op_cutting_tools_usage u ON u.cutting_tools_id = ct.id
             LEFT JOIN t_production_op p ON p.id_production = u.id_production AND p.tanggal BETWEEN ? AND ?
             GROUP BY ct.id, ct.code, ct.code_group
             ORDER BY usage_count DESC, ct.code ASC',
            [$dari, $sampai],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function dailyOkReport(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT DATE_FORMAT(tanggal, "%Y-%m-%d") AS tanggal,
                    SUM(qty_ok) AS total_ok,
                    SUM(qty_ng) AS total_ng,
                    SUM(target_mc) AS total_target
             FROM v_production_op
             WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             GROUP BY tanggal
             ORDER BY tanggal ASC',
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productMonthlySummary(int $year, int $month, ?string $customer = null): array
    {
        $where = ['YEAR(p.tanggal) = ?', 'MONTH(p.tanggal) = ?'];
        $bindings = [$year, $month];

        if ($customer !== null && trim($customer) !== '') {
            $where[] = 'p.customer = ?';
            $bindings[] = trim($customer);
        }

        return $this->mapRows(DB::select(
            'SELECT b.kp_pr AS kode_product,
                    b.np_pr AS nama_product,
                    p.customer,
                    SUM(p.qty_ok) AS total_ok,
                    SUM(p.qty_ng) AS total_ng,
                    ROUND(SUM(p.qty_lt), 2) AS total_lt,
                    ROUND(SUM(p.runner), 2) AS total_runner
             FROM t_production_op p
             JOIN select_bom b ON b.id_bom = p.id_bom
             WHERE '.implode(' AND ', $where).'
             GROUP BY b.kp_pr, b.np_pr, p.customer
             ORDER BY b.kp_pr ASC',
            $bindings,
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function productMonthlyNgDetail(int $year, int $month, ?string $customer = null): array
    {
        $where = ['YEAR(p.tanggal) = ?', 'MONTH(p.tanggal) = ?', "dl.type = 'NG'", 'dl.qty > 0'];
        $bindings = [$year, $month];

        if ($customer !== null && trim($customer) !== '') {
            $where[] = 'p.customer = ?';
            $bindings[] = trim($customer);
        }

        return $this->mapRows(DB::select(
            'SELECT b.kp_pr AS kode_product,
                    dl.nama AS ng_type,
                    SUM(dl.qty) AS qty_ng
             FROM t_production_op p
             JOIN select_bom b ON b.id_bom = p.id_bom
             JOIN t_production_op_dl dl ON dl.id_production = p.id_production
             WHERE '.implode(' AND ', $where).'
             GROUP BY b.kp_pr, dl.nama
             ORDER BY b.kp_pr ASC, dl.nama ASC',
            $bindings,
        ));
    }

    /**
     * @return list<string>
     */
    public function listCustomers(): array
    {
        $rows = DB::table('t_production_op')
            ->select('customer')
            ->whereNotNull('customer')
            ->where('customer', '<>', '')
            ->distinct()
            ->orderBy('customer')
            ->pluck('customer')
            ->all();

        $out = [];
        foreach ($rows as $c) {
            if (is_scalar($c)) {
                $out[] = (string) $c;
            }
        }

        return $out;
    }
}
