<?php

namespace App\Services\Master;

use App\Repositories\MasterRepository;
use InvalidArgumentException;

class MasterCrudService
{
    public function __construct(
        private readonly MasterRepository $repository,
    ) {}

    /**
     * @param  array<mixed>  $rows
     */
    public function addRows(string $scope, string $table, array $rows): int
    {
        if (! MasterAllowlist::isAllowedForScope($scope, $table)) {
            throw new InvalidArgumentException("Table [{$table}] is not allowed for {$scope}.");
        }

        $inserted = 0;
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            /** @var array<string, mixed> $row */
            $filtered = MasterAllowlist::filterWritableRow($table, $row);
            if ($filtered === []) {
                continue;
            }
            $this->repository->insertRow($table, $filtered);
            $inserted++;
        }

        return $inserted;
    }

    /**
     * @param  array<mixed>  $rows
     */
    public function editRows(string $scope, string $table, string $whereColumn, string|int $id, array $rows): int
    {
        if (! MasterAllowlist::isAllowedForScope($scope, $table, $whereColumn)) {
            throw new InvalidArgumentException("Target [{$table}.{$whereColumn}] is not allowed for {$scope}.");
        }

        $updated = 0;
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            /** @var array<string, mixed> $row */
            $filtered = MasterAllowlist::filterWritableRow($table, $row);
            if ($filtered === []) {
                continue;
            }
            $updated += $this->repository->updateByKey($table, $whereColumn, $id, $filtered);
        }

        return $updated;
    }

    public function deleteRow(string $scope, string $table, string $whereColumn, string $id): int
    {
        if (! MasterAllowlist::isAllowedForScope($scope, $table, $whereColumn)) {
            throw new InvalidArgumentException("Delete target [{$table}.{$whereColumn}] is not allowed for {$scope}.");
        }

        $cleanId = trim(ltrim($id, '/'));

        return $this->repository->deleteByKey($table, $whereColumn, $cleanId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRecord(string $scope, string $table, string $whereColumn, string $id): ?array
    {
        if (! MasterAllowlist::isAllowedForScope($scope, $table, $whereColumn)) {
            throw new InvalidArgumentException("Read target [{$table}.{$whereColumn}] is not allowed for {$scope}.");
        }

        return $this->repository->findByKey($table, $whereColumn, trim(ltrim($id, '/')));
    }
}
