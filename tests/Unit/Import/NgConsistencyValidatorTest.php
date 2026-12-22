<?php

namespace Tests\Unit\Import;

use App\Services\Import\NgConsistencyValidator;
use PHPUnit\Framework\TestCase;

class NgConsistencyValidatorTest extends TestCase
{
    public function test_returns_null_when_total_defect_matches_sum_of_ng_columns(): void
    {
        $row = [
            'Product ID' => 'KP-001',
            'Tanggal' => '2026-10-16',
            'Mesin' => '1',
            'Shift' => '1',
            'Total Defect' => '15',
            'NG-Flash' => '10',
            'NG-Scratch' => '5',
        ];

        $this->assertNull(NgConsistencyValidator::checkRow($row, 2));
    }

    public function test_returns_warning_when_total_defect_differs_from_ng_sum(): void
    {
        $row = [
            'Product ID' => 'KP-001',
            'Tanggal' => '2026-10-16',
            'Mesin' => '1',
            'Shift' => '1',
            'Total Defect' => '20',
            'NG-Flash' => '10',
            'NG-Scratch' => '5',
        ];

        $warning = NgConsistencyValidator::checkRow($row, 2);
        $this->assertNotNull($warning);
        $this->assertStringContainsString("'Total Defect'=20", $warning);
        $this->assertStringContainsString('sum(NG-*)=15', $warning);
    }
}
