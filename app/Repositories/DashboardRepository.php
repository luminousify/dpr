<?php

namespace App\Repositories;

use App\Repositories\Concerns\MapsQueryRows;
use Illuminate\Support\Facades\DB;

class DashboardRepository
{
    use MapsQueryRows;

    /**
     * @return array<string, mixed>
     */
    public function headerMetrics(string $tanggal, string $shift = 'All'): array
    {
        $sql = 'SELECT IFNULL(SUM(p.qty_ok), 0) AS ok,
                       IFNULL(SUM(p.qty_ng), 0) AS ng,
                       IFNULL(SUM(p.qty_lt), 0) AS lt,
                       IFNULL(SUM(p.nett_prod), 0) AS nett_prod,
                       IFNULL(SUM(p.gross_prod), 0) AS gross_prod,
                       IFNULL(SUM(p.ct_standar), 0) AS ct_standar,
                       (IFNULL(SUM(p.ct_standar) / NULLIF(SUM(p.gross_prod), 0), 0) * 100) AS persen_Gross,
                       (IFNULL(SUM(p.ct_standar) / NULLIF(SUM(p.nett_prod), 0), 0) * 100) AS persen_Nett
                FROM productivity_by_day AS p
                WHERE p.tanggal = ?';
        $bindings = [$tanggal];

        if ($shift !== 'All' && $shift !== '') {
            $sql .= ' AND p.shift = ?';
            $bindings[] = $shift;
        }

        $row = DB::selectOne($sql, $bindings);

        return $row === null ? [
            'ok' => 0,
            'ng' => 0,
            'lt' => 0,
            'nett_prod' => 0,
            'gross_prod' => 0,
            'ct_standar' => 0,
            'persen_Gross' => 0,
            'persen_Nett' => 0,
        ] : (array) $row;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function machineRecap(string $tanggal): array
    {
        $rows = DB::select(
            'SELECT p.tanggal, p.shift,
                    SUM(p.running) AS sumRun,
                    SUM(p.man_power) AS sumPower,
                    MAX(q.total) AS total,
                    MAX(q.total_tidak_hadir) AS total_tidak_hadir,
                    MAX(q.sisa_mp_hadir) AS sisa_mp_hadir
             FROM machine_use AS p
             LEFT JOIN total_mp AS q ON q.tanggal = p.tanggal AND q.shift = p.shift
             WHERE p.tanggal = ?
             GROUP BY p.tanggal, p.shift
             ORDER BY p.tanggal, p.shift',
            [$tanggal],
        );

        return $this->mapRows($rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function ngLtByKanit(string $tanggal): array
    {
        $rows = DB::select(
            'SELECT q.kanit,
                    SUM(q.qty_ok + q.qty_ng) AS total_produksi,
                    SUM(q.qty_ok) AS total_ok,
                    SUM(q.qty_ng) AS total_ng,
                    ROUND(SUM(q.qty_lt), 2) AS total_lt
             FROM v_production_op AS q
             WHERE q.tanggal = ?
             GROUP BY q.kanit
             ORDER BY SUM(q.qty_ng) DESC',
            [$tanggal],
        );

        return $this->mapRows($rows);
    }
}
