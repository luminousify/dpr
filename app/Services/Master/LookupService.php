<?php

namespace App\Services\Master;

use App\Repositories\LookupRepository;

/**
 * Strict allowlist lookup service for legacy getDataDetail and
 * getPlanforMachineToday AJAX endpoints. Never returns password fields.
 */
class LookupService
{
    /**
     * Public login lookups return ONLY divisi.
     *
     * @var array<string, array{table: string, where: string, columns: list<string>}>
     */
    private const PUBLIC_RULES = [
        'login_control' => [
            'table' => 'user',
            'where' => 'user_name',
            'columns' => ['divisi'],
        ],
        'c_operator_public' => [
            'table' => 't_operator',
            'where' => 'nik',
            'columns' => ['divisi'],
        ],
    ];

    /**
     * Authenticated lookups (operator or admin) with explicit non-credential columns.
     *
     * @var array<string, array{where: list<string>, columns: list<string>}>
     */
    private const AUTH_RULES = [
        'planformachine' => [
            'where' => ['machno'],
            'columns' => ['machno', 'kode_produk', 'nama_produk', 'material_name', 'prod_qty', 'tonnase', 'ct_mesin', 'tanggal'],
        ],
        't_bom' => [
            'where' => ['id_bom'],
            'columns' => ['id_bom', 'id_product', 'nama_bom', 'group_bom', 'cyt_mp_bom', 'cyt_mc_bom', 'divisi'],
        ],
        't_product' => [
            'where' => ['id_product', 'kode_product'],
            'columns' => ['id_product', 'kode_product', 'nama_product', 'kode_proses', 'nama_proses', 'cavity', 'cyt_mc', 'cyt_quo', 'customer', 'divisi', 'mp_standar'],
        ],
    ];

    public function __construct(
        private readonly LookupRepository $repository,
    ) {}

    /**
     * @return array{allowed: true, data: array<string, mixed>|null}|array{allowed: false}
     */
    public function lookupAdminLoginDivisi(string $table, string $where, string $value): array
    {
        $rule = self::PUBLIC_RULES['login_control'];
        if ($table !== $rule['table'] || $where !== $rule['where']) {
            return ['allowed' => false];
        }

        return [
            'allowed' => true,
            'data' => $this->repository->findFirstByColumn($rule['table'], $rule['where'], $value, $rule['columns']),
        ];
    }

    /**
     * @return array{allowed: true, data: array<string, mixed>|null}|array{allowed: false}
     */
    public function lookupOperatorDetail(string $table, string $where, string $value, bool $isAuthenticated): array
    {
        $publicRule = self::PUBLIC_RULES['c_operator_public'];
        if ($table === $publicRule['table'] && $where === $publicRule['where']) {
            return [
                'allowed' => true,
                'data' => $this->repository->findFirstByColumn($publicRule['table'], $publicRule['where'], $value, $publicRule['columns']),
            ];
        }

        if (! $isAuthenticated) {
            return ['allowed' => false];
        }

        if (! isset(self::AUTH_RULES[$table]) || ! in_array($where, self::AUTH_RULES[$table]['where'], true)) {
            return ['allowed' => false];
        }

        return [
            'allowed' => true,
            'data' => $this->repository->findFirstByColumn($table, $where, $value, self::AUTH_RULES[$table]['columns']),
        ];
    }

    /**
     * @return array{allowed: true, data: array<string, mixed>|null}|array{allowed: false}
     */
    public function lookupMachinePlan(string $table, string $where, string $machNo): array
    {
        if ($table !== 'planformachine' || $where !== 'machno') {
            return ['allowed' => false];
        }

        return [
            'allowed' => true,
            'data' => $this->repository->findFirstByColumn(
                'planformachine',
                'machno',
                $machNo,
                self::AUTH_RULES['planformachine']['columns'],
            ),
        ];
    }
}
