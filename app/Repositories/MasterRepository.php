<?php

namespace App\Repositories;

use App\Repositories\Concerns\MapsQueryRows;
use Illuminate\Support\Facades\DB;

class MasterRepository
{
    use MapsQueryRows;

    /**
     * @param  'asc'|'desc'  $direction
     * @return list<array<string, mixed>>
     */
    public function allRows(string $table, ?string $orderBy = null, string $direction = 'asc'): array
    {
        $query = DB::table($table);
        if ($orderBy !== null) {
            $query->orderBy($orderBy, $direction);
        }

        return $this->mapRows($query->get());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByKey(string $table, string $keyColumn, string|int $id): ?array
    {
        $row = DB::table($table)->where($keyColumn, $id)->first();

        return $row === null ? null : (array) $row;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function insertRow(string $table, array $data): int
    {
        return DB::table($table)->insertGetId($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateByKey(string $table, string $keyColumn, string|int $id, array $data): int
    {
        return DB::table($table)->where($keyColumn, $id)->update($data);
    }

    public function deleteByKey(string $table, string $keyColumn, string|int $id): int
    {
        return DB::table($table)->where($keyColumn, $id)->delete();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listDefaultProducts(): array
    {
        return $this->mapRows(
            DB::table('t_product')
                ->select([
                    'id_product', 'kode_product', 'nama_product', 'MomID', 'MomProduct',
                    'kode_proses', 'nama_proses', 'usage', 'cavity', 'sp', 'type',
                    'cyt_mc', 'cyt_quo', 'customer', 'AccID', 'AccInv', 'divisi',
                    'cost', 'discontinue', 'mp_standar',
                ])
                ->where('cost', '1')
                ->limit(100)
                ->get(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchProducts(string $divisi, string $keyword): array
    {
        return $this->mapRows(
            DB::table('t_product')
                ->select([
                    'id_product', 'kode_product', 'nama_product', 'MomID', 'MomProduct',
                    'kode_proses', 'nama_proses', 'usage', 'cavity', 'sp', 'type',
                    'cyt_mc', 'cyt_quo', 'customer', 'AccID', 'AccInv', 'divisi',
                    'cost', 'discontinue', 'mp_standar',
                ])
                ->where('divisi', $divisi)
                ->where(function ($q) use ($keyword): void {
                    $q->where('kode_product', 'like', '%'.$keyword.'%')
                        ->orWhere('nama_product', 'like', '%'.$keyword.'%');
                })
                ->get(),
        );
    }

    public function duplicateKodeProductExists(string $kodeProduct, ?int $excludeId = null): bool
    {
        $query = DB::table('t_product')->whereRaw('TRIM(kode_product) = ?', [trim($kodeProduct)]);
        if ($excludeId !== null) {
            $query->where('id_product', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMasterBom(): array
    {
        return $this->allRows('v_master_bom');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBomWithDetails(int $idBom): ?array
    {
        $row = DB::selectOne(
            'SELECT q.id_bom, q.nama_bom, q.aktif_non_aktif,
                    r.id_product, r.kode_product, r.nama_product, r.nama_proses,
                    q.cyt_mc_bom,
                    w.id_product AS id_productBOMDetail,
                    r_new.kode_product AS kode_productBOMDetail,
                    r_new.nama_product AS nama_productBOMDetail
             FROM t_bom q
             LEFT JOIN t_bom_detail w ON q.id_bom = w.id_bom
             LEFT JOIN t_product r ON q.id_product = r.id_product
             LEFT JOIN t_product r_new ON w.id_product = r_new.id_product
             WHERE q.id_bom = ?
             LIMIT 1',
            [$idBom],
        );

        return $row === null ? null : (array) $row;
    }

    /**
     * @param  list<array<string, mixed>>  $boms
     * @param  list<array<string, mixed>>  $details
     */
    public function insertBomWithDetails(array $boms, array $details): void
    {
        DB::transaction(static function () use ($boms, $details): void {
            foreach ($boms as $bom) {
                DB::table('t_bom')->insert($bom);
            }
            foreach ($details as $detail) {
                DB::table('t_bom_detail')->insert($detail);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $bomData
     * @param  array<string, mixed>|null  $detailData
     */
    public function updateBomWithDetail(int $idBom, array $bomData, ?array $detailData = null): void
    {
        DB::transaction(static function () use ($idBom, $bomData, $detailData): void {
            DB::table('t_bom')->where('id_bom', $idBom)->update($bomData);
            if ($detailData !== null && $detailData !== []) {
                DB::table('t_bom_detail')->where('id_bom', $idBom)->update($detailData);
            }
        });
    }

    public function deleteBomWithDetails(int $idBom): void
    {
        DB::transaction(static function () use ($idBom): void {
            DB::table('t_bom')->where('id_bom', $idBom)->delete();
            DB::table('t_bom_detail')->where('id_bom', $idBom)->delete();
        });
    }

    public function maxBomId(): int
    {
        $row = DB::selectOne('SELECT IFNULL(MAX(id_bom), 0) AS id_bom FROM t_bom');

        return $row !== null && isset($row->id_bom) && is_numeric($row->id_bom) ? (int) $row->id_bom : 0;
    }

    public function duplicateBomByProductExists(int $idProduct, ?int $excludeId = null): bool
    {
        $query = DB::table('t_bom')->where('id_product', $idProduct);
        if ($excludeId !== null) {
            $query->where('id_bom', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * @return list<array{id: int|string, nama: string, text: string, mp_standar: mixed}>
     */
    public function searchProductRelease(string $searchTerm): array
    {
        $rows = DB::table('t_product')
            ->select(['id_product', 'kode_product', 'nama_product', 'mp_standar'])
            ->where(function ($q) use ($searchTerm): void {
                $q->where('kode_product', 'like', '%'.$searchTerm.'%')
                    ->orWhere('nama_product', 'like', '%'.$searchTerm.'%');
            })
            ->groupBy(['id_product', 'kode_product', 'nama_product', 'mp_standar'])
            ->limit(50)
            ->get();

        $out = [];
        foreach ($rows as $row) {
            $kode = is_scalar($row->kode_product ?? null) ? (string) $row->kode_product : '';
            $nama = is_scalar($row->nama_product ?? null) ? (string) $row->nama_product : '';
            $id = is_int($row->id_product) || is_string($row->id_product) ? $row->id_product : 0;

            $out[] = [
                'id' => $id,
                'nama' => $nama,
                'text' => $kode.' ('.$nama.')',
                'mp_standar' => $row->mp_standar ?? null,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMachinesWithNames(): array
    {
        return $this->mapRows(
            DB::table('t_no_mesin')
                ->leftJoin('t_nama_mesin', 't_no_mesin.id_nama_mesin', '=', 't_nama_mesin.id_nama_mesin')
                ->select(['t_no_mesin.*', 't_nama_mesin.nama_mesin'])
                ->orderByRaw('CAST(t_no_mesin.no_mesin AS UNSIGNED) ASC')
                ->get(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listMachineNames(): array
    {
        return $this->mapRows(
            DB::table('t_nama_mesin')
                ->select(['id_nama_mesin', 'nama_mesin'])
                ->orderBy('nama_mesin')
                ->get(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listDefectCategories(): array
    {
        return $this->allRows('master_kategori_defect', 'nama_kategori', 'asc');
    }

    public function addDefectCategory(string $namaKategori): bool
    {
        return DB::table('master_kategori_defect')->insert(['nama_kategori' => $namaKategori]);
    }

    public function deleteDefectCategory(int $id): bool
    {
        return DB::table('master_kategori_defect')
            ->where('id_master_kategori_defect', $id)
            ->delete() > 0;
    }
}
