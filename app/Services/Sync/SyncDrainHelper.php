<?php

namespace App\Services\Sync;

use App\Services\Dpr\DprBatchBuilder;

/**
 * Pure helper for the async queue drain worker and supervisor duplicate approval.
 */
class SyncDrainHelper
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *   ok: true,
     *   id_production: string,
     *   users: list<array<string, mixed>>,
     *   detail: list<array<string, mixed>>,
     *   detailLT: list<array<string, mixed>>,
     *   ress: list<array<string, mixed>>,
     *   cutting_tools_ids: list<scalar>,
     *   runner: string,
     *   confirm_duplicate: bool
     * }|array{ok: false, error: string}
     */
    public static function normalizePayload(array $payload): array
    {
        if (
            ! isset($payload['id_production'])
            || ! is_string($payload['id_production'])
            || trim($payload['id_production']) === ''
        ) {
            return ['ok' => false, 'error' => 'Missing or empty id_production'];
        }

        return [
            'ok' => true,
            'id_production' => trim($payload['id_production']),
            'users' => self::extractSection($payload, 'user'),
            'detail' => self::extractSection($payload, 'detail'),
            'detailLT' => self::extractSection($payload, 'detailLT'),
            'ress' => self::extractSection($payload, 'ress'),
            'cutting_tools_ids' => self::extractCuttingTools($payload),
            'runner' => self::extractRunner($payload),
            'confirm_duplicate' => self::extractConfirmDuplicate($payload),
        ];
    }

    public static function decideStatus(bool $isDuplicate, bool $confirmDuplicate): string
    {
        if ($isDuplicate && ! $confirmDuplicate) {
            return 'duplicate_review';
        }

        return 'done';
    }

    /**
     * @param  array<string, mixed>  $norm
     * @return list<array{table: string, rows: list<array<string, mixed>>}>
     */
    public static function buildInsertPlan(array $norm, string $idProduction, string $inputTs): array
    {
        $runner = isset($norm['runner']) && is_scalar($norm['runner']) ? (string) $norm['runner'] : '';

        $users = is_array($norm['users'] ?? null) ? $norm['users'] : [];
        $detail = is_array($norm['detail'] ?? null) ? $norm['detail'] : [];
        $detailLt = is_array($norm['detailLT'] ?? null) ? $norm['detailLT'] : [];
        $ress = is_array($norm['ress'] ?? null) ? $norm['ress'] : [];
        $cuttingTools = is_array($norm['cutting_tools_ids'] ?? null) ? $norm['cutting_tools_ids'] : [];

        $userRows = DprBatchBuilder::buildProductionOpRows($users, [
            'tanggal_input' => $inputTs,
            'runner' => $runner,
            'id_production' => $idProduction,
        ]);

        $childExtra = ['id_production' => $idProduction];

        $detailRows = DprBatchBuilder::buildChildRows($detail, $childExtra);
        $detailLtRows = DprBatchBuilder::buildChildRows($detailLt, $childExtra);
        $ressRows = DprBatchBuilder::buildChildRows($ress, [
            'id_production' => $idProduction,
            'runner' => $runner,
        ]);
        $ctRows = DprBatchBuilder::buildCuttingToolsRows($cuttingTools, $idProduction);

        return [
            ['table' => 't_production_op', 'rows' => $userRows],
            ['table' => 't_production_op_dl', 'rows' => $detailRows],
            ['table' => 't_production_op_dl', 'rows' => $detailLtRows],
            ['table' => 't_production_op_release', 'rows' => $ressRows],
            ['table' => 't_production_op_cutting_tools_usage', 'rows' => $ctRows],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private static function extractSection(array $payload, string $key): array
    {
        if (! isset($payload[$key]) || ! is_array($payload[$key])) {
            return [];
        }

        $out = [];
        foreach ($payload[$key] as $entry) {
            if (is_array($entry)) {
                /** @var array<string, mixed> $entry */
                $out[] = $entry;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<scalar>
     */
    private static function extractCuttingTools(array $payload): array
    {
        if (! isset($payload['cutting_tools_ids']) || ! is_array($payload['cutting_tools_ids'])) {
            return [];
        }

        $out = [];
        foreach ($payload['cutting_tools_ids'] as $id) {
            if (is_scalar($id) && (string) $id !== '') {
                $out[] = $id;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function extractRunner(array $payload): string
    {
        if (! isset($payload['runner']) || ! is_scalar($payload['runner'])) {
            return '';
        }

        return (string) $payload['runner'];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function extractConfirmDuplicate(array $payload): bool
    {
        $v = $payload['confirm_duplicate'] ?? null;

        if (is_bool($v)) {
            return $v;
        }
        if (is_string($v)) {
            return $v === '1';
        }
        if (is_int($v)) {
            return $v === 1;
        }

        return false;
    }
}
