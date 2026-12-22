<?php

namespace App\Repositories;

use App\Repositories\Concerns\MapsQueryRows;
use Illuminate\Support\Facades\DB;

class OperationsRepository
{
    use MapsQueryRows;

    /**
     * @return list<array<string, mixed>>
     */
    public function listOperasiMesin(string $dari, string $sampai, int $shift, string $line): array
    {
        $query = DB::table('operasi_mesin')
            ->whereBetween('tanggal', [$dari, $sampai])
            ->where('shift', $shift);

        if ($line !== '' && $line !== 'All') {
            $query->where('line', $line);
        }

        return $this->mapRows($query->orderBy('no_mesin')->get()->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMachineUseSummary(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT tanggal, shift, line,
                    SUM(CASE WHEN running = 1 THEN 1 ELSE 0 END) AS running_count,
                    SUM(CASE WHEN running = 0 THEN 1 ELSE 0 END) AS idle_count
             FROM machine_use
             WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             GROUP BY tanggal, shift, line
             ORDER BY tanggal DESC, shift ASC',
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listTotalMp(int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT * FROM total_mp WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ? ORDER BY tanggal DESC, shift ASC',
            [$year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listActiveMachines(string $divisi, ?string $line = null): array
    {
        $query = DB::table('t_no_mesin')->where('aktif', 1);
        if ($divisi !== '') {
            $query->where('divisi', $divisi);
        }
        if ($line !== null && $line !== '' && $line !== 'All') {
            $query->where('line', $line);
        }

        return $this->mapRows($query->orderBy('no_mesin')->get()->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listLayarMonitoring(string $tanggal, string $shift): array
    {
        return $this->mapRows(
            DB::table('operasi_mesin')
                ->where('tanggal', $tanggal)
                ->where('shift', $shift)
                ->orderBy('no_mesin')
                ->get()
                ->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listLayarDetail(string $tanggal, string $noMesin): array
    {
        return $this->mapRows(
            DB::table('operasi_mesin')
                ->where('tanggal', $tanggal)
                ->where('no_mesin', $noMesin)
                ->orderBy('shift')
                ->get()
                ->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMachineUseToCopy(string $tanggal, string $group, string $line, string $divisi): array
    {
        $query = DB::table('machine_use')->where('tanggal', $tanggal);
        if ($group !== '') {
            $query->where('group', $group);
        }
        if ($line !== '' && $line !== 'All') {
            $query->where('line', $line);
        }
        if ($divisi !== '') {
            $query->where('divisi', $divisi);
        }

        return $this->mapRows($query->orderBy('no_mesin')->get()->all());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findMachineUseById(int $id): ?array
    {
        $row = DB::table('machine_use')->where('id_machine_use', $id)->first();

        return $row !== null ? (array) $row : null;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function insertMachineUseBatch(array $rows): void
    {
        if ($rows !== []) {
            DB::table('machine_use')->insert($rows);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateMachineUse(int $id, array $data): int
    {
        return DB::table('machine_use')->where('id_machine_use', $id)->update($data);
    }

    public function deleteMachineUse(int $id): int
    {
        return DB::table('machine_use')->where('id_machine_use', $id)->delete();
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function insertTotalMpBatch(array $rows): void
    {
        if ($rows !== []) {
            DB::table('total_mp')->insert($rows);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTotalMp(int $id, array $data): int
    {
        return DB::table('total_mp')->where('id_mp', $id)->update($data);
    }

    public function deleteTotalMp(int $id): int
    {
        return DB::table('total_mp')->where('id_mp', $id)->delete();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchTonaseMachines(string $term): array
    {
        $query = DB::table('t_no_mesin')->select(['id_no_mesin', 'no_mesin', 'tonnase']);
        if ($term !== '') {
            $query->where(function ($q) use ($term): void {
                $q->where('tonnase', 'like', '%'.$term.'%')
                    ->orWhere('no_mesin', 'like', '%'.$term.'%');
            });
        }

        return $this->mapRows($query->groupBy('tonnase')->orderBy('tonnase')->limit(30)->get()->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchMachines(string $term): array
    {
        $query = DB::table('t_no_mesin')->select(['id_no_mesin', 'no_mesin', 'tonnase']);
        if ($term !== '') {
            $query->where('no_mesin', 'like', '%'.$term.'%');
        }

        return $this->mapRows($query->orderBy('no_mesin')->limit(30)->get()->all());
    }

    public function countMachineUseCheck(?string $tanggal, ?string $shift, ?string $line): int
    {
        $query = DB::table('machine_use');
        if ($tanggal !== null && $tanggal !== '') {
            $query->where('tanggal', $tanggal);
        }
        if ($shift !== null && $shift !== '') {
            $query->where('shift', $shift);
        }
        if ($line !== null && $line !== '') {
            $query->where('line', $line);
        }

        return $query->count();
    }

    public function deleteAllowlistedRow(string $table, string $pkCol, int|string $id): int
    {
        return DB::table($table)->where($pkCol, $id)->delete();
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function insertAllowlistedBatch(string $table, array $rows): void
    {
        if ($rows !== []) {
            DB::table($table)->insert($rows);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAllowlistedRow(string $table, string $pkCol, int|string $id, array $data): int
    {
        return DB::table($table)->where($pkCol, $id)->update($data);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findAllowlistedRow(string $table, string $pkCol, int|string $id): ?array
    {
        $row = DB::table($table)->where($pkCol, $id)->first();

        return $row !== null ? (array) $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listProductionPlans(string $tanggal): array
    {
        return $this->mapRows(
            DB::table('prod_plan_harian')
                ->where('tanggal', $tanggal)
                ->orderBy('no_mesin')
                ->get()
                ->all(),
        );
    }

    /**
     * @param  list<string>  $dates
     * @param  list<array<string, mixed>>  $rows
     */
    public function replaceProductionPlansForDates(array $dates, array $rows): void
    {
        DB::transaction(function () use ($dates, $rows): void {
            if ($dates !== []) {
                DB::table('prod_plan_harian')->whereIn('tanggal', $dates)->delete();
            }
            if ($rows !== []) {
                DB::table('prod_plan_harian')->insert($rows);
            }
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchProductsForPlan(string $term): array
    {
        return $this->mapRows(
            DB::table('v_bom_product_release')
                ->select(['kode_product', 'nama_product', 'nama_product_release', 'cyt_mc'])
                ->where(function ($q) use ($term): void {
                    $q->where('kode_product', 'like', '%'.$term.'%')
                        ->orWhere('nama_product', 'like', '%'.$term.'%');
                })
                ->groupBy('kode_product')
                ->limit(20)
                ->get()
                ->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMaterialTransactions(string $dari, string $sampai): array
    {
        return $this->mapRows(
            DB::table('material_transaction')
                ->whereBetween('tanggal', [$dari, $sampai])
                ->orderByDesc('tanggal')
                ->orderBy('no_mesin')
                ->get()
                ->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMaterialTransactionsByDate(string $tanggal): array
    {
        return $this->mapRows(
            DB::table('material_transaction')
                ->where('tanggal', $tanggal)
                ->orderBy('no_mesin')
                ->get()
                ->all(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function reportMaterialByMachine(int $noMesin, int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT * FROM material_transaction
             WHERE no_mesin = ? AND YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             ORDER BY tanggal ASC',
            [$noMesin, $year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function reportMaterialByPart(string $product, int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT * FROM material_transaction
             WHERE (kode_produk LIKE ? OR nama_produk LIKE ?) AND YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             ORDER BY tanggal ASC',
            ['%'.$product.'%', '%'.$product.'%', $year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function reportMaterialByMaterial(string $material, int $year, int $month): array
    {
        return $this->mapRows(DB::select(
            'SELECT * FROM material_transaction
             WHERE material LIKE ? AND YEAR(tanggal) = ? AND MONTH(tanggal) = ?
             ORDER BY tanggal ASC',
            ['%'.$material.'%', $year, $month],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchProducts(string $term, ?string $type = null): array
    {
        $query = DB::table('t_product')->select(['id_product', 'kode_product', 'nama_product', 'type']);
        if ($type !== null && $type !== '') {
            $query->where('type', $type);
        }
        if ($term !== '') {
            $query->where(function ($q) use ($term): void {
                $q->where('kode_product', 'like', '%'.$term.'%')
                    ->orWhere('nama_product', 'like', '%'.$term.'%');
            });
        }

        return $this->mapRows($query->orderBy('kode_product')->limit(20)->get()->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRunnerByDate(string $tanggal): array
    {
        return $this->mapRows(DB::select(
            'SELECT id_production_op, id_production, tanggal, mesin, shift, kode_product, nama_product,
                    qty_ok, runner, loss_purge, operator, kanit
             FROM v_production_op
             WHERE tanggal = ?
             ORDER BY mesin ASC, shift ASC',
            [$tanggal],
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listRunnerForEdit(string $tanggal, string $kodeProduct, ?string $noMesin = null): array
    {
        $where = ['tanggal = ?', 'kode_product = ?'];
        $bindings = [$tanggal, $kodeProduct];
        if ($noMesin !== null && $noMesin !== '') {
            $where[] = 'mesin = ?';
            $bindings[] = $noMesin;
        }

        return $this->mapRows(DB::select(
            'SELECT id_production_op, id_production, tanggal, mesin, shift, kode_product, nama_product,
                    qty_ok, runner, loss_purge
             FROM v_production_op
             WHERE '.implode(' AND ', $where).'
             ORDER BY shift ASC',
            $bindings,
        ));
    }

    public function updateRunnerProduction(int $idProductionOp, float $lossPurge, float $runner): int
    {
        return DB::table('t_production_op')
            ->where('id_production_op', $idProductionOp)
            ->update([
                'loss_purge' => $lossPurge,
                'runner' => $runner,
            ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listAllProducts(): array
    {
        return $this->mapRows(
            DB::table('t_product')->orderBy('kode_product')->limit(500)->get()->all(),
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findProductById(int $idProduct): ?array
    {
        $row = DB::table('t_product')->where('id_product', $idProduct)->first();

        return $row !== null ? (array) $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listInventoryProductHistory(int $idProduct, ?string $yearMonth = null): array
    {
        $where = ['b.id_product = ?'];
        $bindings = [$idProduct];

        if ($yearMonth !== null && preg_match('/^\d{4}-\d{2}$/', $yearMonth) === 1) {
            $where[] = 'DATE_FORMAT(p.tanggal, "%Y-%m") = ?';
            $bindings[] = $yearMonth;
        }

        return $this->mapRows(DB::select(
            'SELECT p.id_production, p.tanggal, p.shift, p.mesin, p.qty_ok, p.qty_ng, p.qty_lt,
                    p.production_time, p.nett_prod, p.gross_prod
             FROM t_production_op p
             JOIN t_bom b ON b.id_bom = p.id_bom
             WHERE '.implode(' AND ', $where).'
             ORDER BY p.tanggal DESC
             LIMIT 200',
            $bindings,
        ));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listUnsentMachineUse(?int $idMachineUse = null): array
    {
        $sql = 'SELECT q.id_machine_use, q.no_mesin, r.ip
                FROM machine_use q
                LEFT JOIN t_no_mesin_copy r ON q.no_mesin = r.no_mesin
                WHERE q.send = 0';
        $bindings = [];

        if ($idMachineUse !== null) {
            $sql .= ' AND q.id_machine_use = ?';
            $bindings[] = $idMachineUse;
        }

        return $this->mapRows(DB::select($sql, $bindings));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listUnsentControllerMachineUse(): array
    {
        return $this->mapRows(DB::select(
            'SELECT q.id_machine_use, q.no_mesin, r.ip
             FROM machine_use_with_controller q
             LEFT JOIN t_no_mesin_copy r ON q.no_mesin = r.no_mesin
             WHERE q.send = 0',
        ));
    }

    public function markMachineUseSent(int $idMachineUse): void
    {
        DB::table('machine_use')
            ->where('id_machine_use', $idMachineUse)
            ->update(['send' => '1']);
    }
}
