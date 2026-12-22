<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait ParsesReportPeriods
{
    protected function parseYear(Request $request): int
    {
        $raw = (string) ($request->input('tahun') ?: date('Y'));
        $year = (int) substr($raw, 0, 4);

        return $year >= 2000 ? $year : (int) date('Y');
    }

    /**
     * @return array{0: int, 1: int}
     */
    protected function parseYearMonth(Request $request): array
    {
        $raw = (string) ($request->input('tahun') ?: date('Y-m'));
        $year = (int) substr($raw, 0, 4);
        $month = (int) substr($raw, 5, 2);

        return [
            $year >= 2000 ? $year : (int) date('Y'),
            ($month >= 1 && $month <= 12) ? $month : (int) date('m'),
        ];
    }
}
