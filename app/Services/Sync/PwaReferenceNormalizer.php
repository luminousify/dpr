<?php

namespace App\Services\Sync;

/**
 * Pure PWA reference-data and operator identity normalizer.
 *
 * Whitelists identity fields and NEVER includes password_op.
 */
class PwaReferenceNormalizer
{
    /** @var list<string> */
    private const SESSION_FIELDS = [
        'id_operator',
        'nik',
        'nama_operator',
        'jabatan',
        'divisi',
        'nama_kanit',
        'status',
    ];

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<array<string, string|null>>
     */
    public static function normalizeBomList(array $rows): array
    {
        $out = [];
        $seen = [];

        foreach ($rows as $row) {
            $idBom = isset($row['id_bom']) && is_scalar($row['id_bom']) ? trim((string) $row['id_bom']) : '';
            if ($idBom === '' || isset($seen[$idBom])) {
                continue;
            }
            $seen[$idBom] = true;

            $namaBom = self::strVal($row, 'nama_bom');
            $kodeProduct = self::strVal($row, 'kode_product');
            $namaProduct = self::strVal($row, 'nama_product');
            $namaProses = self::strVal($row, 'nama_proses');
            $cavity = $row['cavity'] ?? null;
            $cavityStr = ($cavity === null || $cavity === '' || ! is_scalar($cavity)) ? '1' : (string) $cavity;

            $cytQuo = null;
            if (array_key_exists('cyt_quo', $row) && $row['cyt_quo'] !== null && is_scalar($row['cyt_quo'])) {
                $cytQuo = (string) $row['cyt_quo'];
            }

            $out[] = [
                'id_bom' => $idBom,
                'nama_bom' => $namaBom,
                'label' => $idBom.' ( '.$namaBom.' )',
                'kp_pr' => $kodeProduct.' ( '.$namaProduct.' - '.$namaProses.' )',
                'cyt_mp_bom' => self::strVal($row, 'cyt_mp_bom'),
                'cyt_mc_bom' => self::strVal($row, 'cyt_mc_bom'),
                'cyt_quo' => $cytQuo,
                'target_shift' => self::strVal($row, 'target_shift'),
                'id_pr' => self::strVal($row, 'id_product'),
                'cavity_product' => $cavityStr,
                'customer' => self::strVal($row, 'customer'),
                'kode_proses' => self::strVal($row, 'kode_proses'),
            ];
        }

        return $out;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<string>
     */
    public static function normalizeKanitList(array $rows): array
    {
        $names = [];

        foreach ($rows as $row) {
            $name = isset($row['nama_operator']) && is_scalar($row['nama_operator'])
                ? trim((string) $row['nama_operator'])
                : '';

            if ($name !== '' && ! in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        sort($names, SORT_STRING);

        return $names;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<array{id: mixed, code: string, label: string, value: string}>
     */
    public static function normalizeCuttingTools(array $rows): array
    {
        $out = [];

        foreach ($rows as $row) {
            $code = isset($row['code']) && is_scalar($row['code']) ? trim((string) $row['code']) : '';
            if ($code === '') {
                continue;
            }

            $out[] = [
                'id' => $row['id'] ?? null,
                'code' => $code,
                'label' => $code,
                'value' => $code,
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, string>
     */
    public static function normalizeSessionIdentity(array $raw): array
    {
        $out = [];

        foreach (self::SESSION_FIELDS as $field) {
            $val = $raw[$field] ?? '';
            $out[$field] = is_scalar($val) ? (string) $val : '';
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function strVal(array $row, string $key): string
    {
        return isset($row[$key]) && is_scalar($row[$key]) ? (string) $row[$key] : '';
    }
}
