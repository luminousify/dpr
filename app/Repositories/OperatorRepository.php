<?php

namespace App\Repositories;

use App\Repositories\Concerns\MapsQueryRows;
use Illuminate\Support\Facades\DB;

class OperatorRepository
{
    use MapsQueryRows;

    /** @var list<string> */
    private const SAFE_OPERATOR_COLUMNS = [
        'id_operator', 'nik', 'nama_operator', 'jabatan', 'divisi', 'nama_kanit', 'line', 'status',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function listKanitOperators(): array
    {
        return $this->mapRows(
            DB::table('t_operator')
                ->select(self::SAFE_OPERATOR_COLUMNS)
                ->where('jabatan', 'kanit')
                ->orderBy('nama_operator', 'asc')
                ->get(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listOperatorsByJabatan(string $jabatan): array
    {
        return $this->mapRows(
            DB::table('t_operator')
                ->select(self::SAFE_OPERATOR_COLUMNS)
                ->where('jabatan', $jabatan)
                ->orderBy('nama_operator', 'asc')
                ->get(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchBom(string $term, int $limit = 10): array
    {
        return $this->mapRows(
            DB::table('adabom')
                ->leftJoin('t_product', 'adabom.id_product', '=', 't_product.id_product')
                ->select(['adabom.*', 't_product.cyt_quo'])
                ->where(function ($q) use ($term): void {
                    $q->where('adabom.id_bom', 'like', '%'.$term.'%')
                        ->orWhere('adabom.nama_bom', 'like', '%'.$term.'%');
                })
                ->orderBy('adabom.id_bom', 'asc')
                ->limit($limit)
                ->get(),
        );
    }

    /**
     * Full BOM list for PWA offline cache (joins t_bom + t_product directly).
     *
     * @return list<array<string, mixed>>
     */
    public function listAllBomForCache(): array
    {
        return $this->mapRows(
            DB::table('t_bom')
                ->leftJoin('t_product', 't_bom.id_product', '=', 't_product.id_product')
                ->select([
                    't_bom.id_bom',
                    't_bom.nama_bom',
                    't_bom.cyt_mp_bom',
                    't_bom.cyt_mc_bom',
                    't_bom.id_product',
                    't_product.kode_product',
                    't_product.nama_product',
                    't_product.nama_proses',
                    't_product.cyt_quo',
                    't_product.target_shift',
                    't_product.customer',
                    't_product.kode_proses',
                    't_product.cavity',
                ])
                ->orderBy('t_bom.id_bom', 'asc')
                ->get(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listBomMachines(string $idBom): array
    {
        return $this->mapRows(
            DB::table('t_bom_mesin')
                ->where('id_bom', $idBom)
                ->orderBy('no_mesin', 'asc')
                ->get(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listBomReleaseItems(string $idBom): array
    {
        return $this->mapRows(
            DB::table('t_bom_detail as b')
                ->leftJoin('t_product as pp', 'pp.id_product', '=', 'b.id_product')
                ->select(['b.id_product', 'pp.kode_product', 'pp.nama_product', 'pp.nama_proses', 'pp.usage', 'b.id_bom'])
                ->where('b.id_bom', $idBom)
                ->get(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchDefectOrLosstime(string $term, string $type): array
    {
        return $this->mapRows(
            DB::table('t_defectdanlosstime')
                ->where('type', $type)
                ->where('nama', 'like', '%'.$term.'%')
                ->orderBy('nama', 'asc')
                ->get(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchCuttingTools(?string $term): array
    {
        $query = DB::table('cutting_tools')->select(['id', 'code']);
        if ($term !== null && $term !== '') {
            $query->where('code', 'like', '%'.$term.'%');
        }

        return $this->mapRows($query->orderBy('code', 'asc')->get());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchProductionPlanByDate(string $date): array
    {
        return $this->mapRows(
            DB::table('production_plan')
                ->where('tanggal', $date)
                ->get(),
        );
    }

    public function idProductionExists(string $idProduction): bool
    {
        return DB::table('t_production_op')
            ->where('id_production', $idProduction)
            ->exists();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findDuplicateEntry(string $tanggal, string $mesin, string $shift, string $idBom): ?array
    {
        $row = DB::table('t_production_op')
            ->select(['id_production_op', 'id_production', 'operator', 'qty_ok', 'tanggal_input'])
            ->where('tanggal', $tanggal)
            ->where('mesin', $mesin)
            ->where('shift', $shift)
            ->where('id_bom', $idBom)
            ->first();

        return $this->mapRow($row);
    }

    /**
     * Atomically applies a canonical insert plan (parent + NG + LT + release + cutting tools).
     *
     * @param  list<array{table: string, rows: list<array<string, mixed>>}>  $plan
     */
    public function executeInsertPlan(array $plan): void
    {
        $allowedTables = [
            't_production_op',
            't_production_op_dl',
            't_production_op_release',
            't_production_op_cutting_tools_usage',
        ];

        DB::transaction(static function () use ($plan, $allowedTables): void {
            foreach ($plan as $group) {
                $table = $group['table'];
                $rows = $group['rows'];

                if ($rows === [] || ! in_array($table, $allowedTables, true)) {
                    continue;
                }

                DB::table($table)->insert($rows);
            }
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listOperatorDpr(string $operatorName): array
    {
        $rows = DB::select(
            'SELECT q.*, t.nama_bom
             FROM t_production_op AS q
             LEFT JOIN t_production_op_release AS r ON r.id_production = q.id_production
             LEFT JOIN t_bom AS t ON t.id_bom = COALESCE(r.id_bom, q.id_bom)
             WHERE q.operator LIKE ?
             GROUP BY q.id_production
             ORDER BY q.tanggal DESC, q.id_production_op DESC',
            [$operatorName],
        );

        return $this->mapRows($rows);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findProductionHeader(string $idProduction): ?array
    {
        return $this->mapRow(
            DB::table('v_production_op')->where('id_production', $idProduction)->first(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listProductionRelease(string $idProduction): array
    {
        return $this->mapRows(
            DB::table('v_production_op_release')->where('id_production', $idProduction)->get(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listProductionDl(string $idProduction, string $type): array
    {
        return $this->mapRows(
            DB::table('t_production_op_dl')
                ->where('id_production', $idProduction)
                ->where('type', $type)
                ->get(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listCuttingToolsUsage(string $idProduction): array
    {
        return $this->mapRows(
            DB::table('t_production_op_cutting_tools_usage as u')
                ->join('cutting_tools as ct', 'u.cutting_tools_id', '=', 'ct.id')
                ->select(['ct.id', 'ct.code', 'ct.code_group'])
                ->where('u.id_production', $idProduction)
                ->get(),
        );
    }
}
