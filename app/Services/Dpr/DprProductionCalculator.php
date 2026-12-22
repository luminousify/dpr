<?php

namespace App\Services\Dpr;

/**
 * Pure production calculation engine mirroring CI3 assets/scripts/input_dpr.js.
 */
class DprProductionCalculator
{
    public static function customRound(float $number): int
    {
        if (! is_finite($number)) {
            return 0;
        }

        $integerPart = (int) floor($number);
        $decimalPart = $number - $integerPart;

        return $decimalPart <= 0.5 ? $integerPart : (int) ceil($number);
    }

    /**
     * @return array{
     *   target_mc: float,
     *   production_time: float,
     *   cal_dt: float,
     *   work_hour: float,
     *   gross_prod: int,
     *   nett_prod: int
     * }
     */
    public static function calculate(
        float $ctMc,
        float $ctQuo,
        float $cavity,
        float $cavity2,
        float $nwtMp,
        float $otMp,
        float $qtyOk,
        float $qtyNg,
        float $lossTimeHours,
    ): array {
        $effectiveCtQuo = $ctQuo > 0 ? $ctQuo : $ctMc;
        $totalWorkHours = $nwtMp + $otMp;

        $targetMc = $effectiveCtQuo > 0
            ? round((3600.0 / $effectiveCtQuo) * ($cavity * $totalWorkHours), 1)
            : 0.0;

        $productionTime = $cavity > 0
            ? round((($qtyOk + $qtyNg) / $cavity) * ($ctMc / 3600.0), 1)
            : 0.0;

        $calDt = max(0.0, round($totalWorkHours - $productionTime - $lossTimeHours, 1));
        $workHour = ($productionTime + $lossTimeHours) - $otMp;

        $grossProd = 0;
        $nettProd = 0;
        if ($cavity2 > 0 && $qtyOk > 0) {
            $grossDenominator = $workHour + $otMp;
            if ($grossDenominator > 0) {
                $grossRaw = 3600.0 / (($qtyOk / $cavity2) / $grossDenominator);
                $grossProd = self::customRound($grossRaw);
            }

            $nettDenominator = $workHour + $otMp - $lossTimeHours;
            if ($nettDenominator > 0) {
                $nettRaw = 3600.0 / (($qtyOk / $cavity2) / $nettDenominator);
                $nettProd = self::customRound($nettRaw);
            }
        }

        return [
            'target_mc' => $targetMc,
            'production_time' => $productionTime,
            'cal_dt' => $calDt,
            'work_hour' => round($workHour, 2),
            'gross_prod' => $grossProd,
            'nett_prod' => $nettProd,
        ];
    }

    public static function buildLotGlobal(string $tanggal, string $mesin, string $shift): string
    {
        $parts = explode('-', $tanggal);
        $yy = $parts[0] !== '' ? substr($parts[0], -2) : date('y');
        $mm = $parts[1] ?? date('m');
        $dd = $parts[2] ?? date('d');

        $shiftLetter = match ($shift) {
            '1' => 'A',
            '2' => 'B',
            '3' => 'C',
            default => strtoupper($shift),
        };

        return $yy.$mm.$dd.$mesin.$shiftLetter;
    }

    public static function groupFromKanit(string $kanit): string
    {
        $lower = strtolower(trim($kanit));

        return match (true) {
            str_contains($lower, 'matsohe') || str_contains($lower, 'rinaldi') => 'A',
            str_contains($lower, 'marjoko') || str_contains($lower, 'alan') => 'B',
            str_contains($lower, 'suroto') || str_contains($lower, 'ramadhan') => 'C',
            default => '',
        };
    }
}
