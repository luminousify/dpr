<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;

class LookupRepository
{
    /**
     * @param  list<string>  $columns
     * @return array<string, mixed>|null
     */
    public function findFirstByColumn(string $table, string $whereColumn, string $value, array $columns): ?array
    {
        $row = DB::table($table)
            ->select($columns)
            ->where($whereColumn, $value)
            ->first();

        if ($row === null) {
            return null;
        }

        return (array) $row;
    }
}
