<?php

namespace App\Repositories\Concerns;

trait MapsQueryRows
{
    /**
     * @param  iterable<mixed>  $rows
     * @return list<array<string, mixed>>
     */
    protected function mapRows(iterable $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $out[] = $row;
            } elseif (is_object($row)) {
                /** @var array<string, mixed> $cast */
                $cast = (array) $row;
                $out[] = $cast;
            }
        }

        return $out;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function mapRow(mixed $row): ?array
    {
        if (is_array($row)) {
            /** @var array<string, mixed> $row */
            return $row;
        }
        if (is_object($row)) {
            /** @var array<string, mixed> $cast */
            $cast = (array) $row;

            return $cast;
        }

        return null;
    }
}
