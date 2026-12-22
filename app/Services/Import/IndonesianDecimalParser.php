<?php

namespace App\Services\Import;

/**
 * Pure parser converting Indonesian and standard numeric strings to float.
 *
 * Examples:
 * - "1.440,5" -> 1440.5
 * - "1.440"   -> 1440.0 (thousand separator pattern)
 * - "1440.5"  -> 1440.5 (standard decimal)
 * - "" / null -> 0.0
 */
class IndonesianDecimalParser
{
    public static function parse(mixed $value): float
    {
        if ($value === null) {
            return 0.0;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (! is_scalar($value)) {
            return 0.0;
        }

        $str = trim((string) $value);
        if ($str === '') {
            return 0.0;
        }

        if (str_contains($str, ',')) {
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);

            return (float) $str;
        }

        if (str_contains($str, '.')) {
            $parts = explode('.', $str);
            $lastPart = end($parts);
            if (count($parts) > 1 && strlen($lastPart) === 3) {
                $isIndonesianThousands = true;
                foreach ($parts as $idx => $part) {
                    if ($idx > 0 && strlen($part) !== 3) {
                        $isIndonesianThousands = false;
                        break;
                    }
                }

                if ($isIndonesianThousands) {
                    $str = str_replace('.', '', $str);
                }
            }
        }

        return (float) $str;
    }
}
