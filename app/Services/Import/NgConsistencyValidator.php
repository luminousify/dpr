<?php

namespace App\Services\Import;

/**
 * Validates whether CSV "Total Defect" reconciles with the sum of all 36 NG-* columns.
 */
class NgConsistencyValidator
{
    /** @var list<string> */
    public const NG_COLUMNS = [
        'NG-Bending',
        'NG-Berawan',
        'NG-Blackdot',
        'NG-Broken',
        'NG-Crack',
        'NG-Dent',
        'NG-Dirty',
        'NG-Discolour',
        'NG-Ejector Mark',
        'NG-Flash',
        'NG-Flow Gate',
        'NG-Flow Mark',
        'NG-Foreign Material',
        'NG-Gas Burn',
        'NG-Gas Mark',
        'NG-Gate Bolong',
        'NG-Gate Long',
        'NG-Hangus',
        'NG-Hike',
        'NG-Oil',
        'NG-Oversize',
        'NG-Pin Plong',
        'NG-Pin Seret',
        'NG-Scratch',
        'NG-Settingan',
        'NG-Short Shoot',
        'NG-Silver',
        'NG-Sink Mark',
        'NG-Undercut',
        'NG-Undersize',
        'NG-Void',
        'NG-Waving',
        'NG-Weld Line',
        'NG-White Dot',
        'NG-White Mark',
        'NG Start Up',
    ];

    /**
     * @param  array<string, mixed>  $row
     */
    public static function checkRow(array $row, int $rowNumber): ?string
    {
        if (! array_key_exists('Total Defect', $row)) {
            return null;
        }

        $totalDefect = (int) IndonesianDecimalParser::parse($row['Total Defect']);
        $sumNg = 0;

        foreach (self::NG_COLUMNS as $col) {
            if (isset($row[$col]) && $row[$col] !== '') {
                $sumNg += (int) IndonesianDecimalParser::parse($row[$col]);
            }
        }

        if ($totalDefect === $sumNg) {
            return null;
        }

        $pid = is_scalar($row['Product ID'] ?? null) ? trim((string) $row['Product ID']) : '';
        $tgl = is_scalar($row['Tanggal'] ?? null) ? trim((string) $row['Tanggal']) : '';
        $mc = is_scalar($row['Mesin'] ?? null) ? trim((string) $row['Mesin']) : '';
        $sh = is_scalar($row['Shift'] ?? null) ? trim((string) $row['Shift']) : '';

        return "Row {$rowNumber} (product={$pid}, date={$tgl}, mc={$mc}, shift={$sh}): 'Total Defect'={$totalDefect} but sum(NG-*)={$sumNg} - defect breakdown does not reconcile. Reports will show {$sumNg} after import.";
    }
}
