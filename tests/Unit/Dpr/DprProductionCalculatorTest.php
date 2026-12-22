<?php

namespace Tests\Unit\Dpr;

use App\Services\Dpr\DprProductionCalculator;
use PHPUnit\Framework\TestCase;

class DprProductionCalculatorTest extends TestCase
{
    public function test_custom_round_matches_legacy_js_half_down_rule(): void
    {
        $this->assertSame(30, DprProductionCalculator::customRound(30.5));
        $this->assertSame(31, DprProductionCalculator::customRound(30.51));
        $this->assertSame(29, DprProductionCalculator::customRound(29.4));
    }

    public function test_calculate_matches_input_dpr_js_formulas(): void
    {
        $result = DprProductionCalculator::calculate(
            ctMc: 30.0,
            ctQuo: 30.0,
            cavity: 2.0,
            cavity2: 2.0,
            nwtMp: 8.0,
            otMp: 0.0,
            qtyOk: 1500.0,
            qtyNg: 60.0,
            lossTimeHours: 0.5,
        );

        // target_mc = (3600/30) * (2 * 8) = 1920
        $this->assertSame(1920.0, $result['target_mc']);
        // production_time = ((1560 / 2) * (30 / 3600)) = 6.5
        $this->assertSame(6.5, $result['production_time']);
        // cal_dt = 8 - 6.5 - 0.5 = 1.0
        $this->assertSame(1.0, $result['cal_dt']);
        // work_hour = (6.5 + 0.5) - 0 = 7.0
        $this->assertSame(7.0, $result['work_hour']);
        // gross = 3600 / ((1500/2) / 7.0) = 33.6 -> 34
        $this->assertSame(34, $result['gross_prod']);
        // nett = 3600 / ((1500/2) / 6.5) = 31.2 -> 31
        $this->assertSame(31, $result['nett_prod']);
    }

    public function test_lot_global_and_group_from_kanit(): void
    {
        $this->assertSame('26101601A', DprProductionCalculator::buildLotGlobal('2026-10-16', '01', '1'));
        $this->assertSame('26101612C', DprProductionCalculator::buildLotGlobal('2026-10-16', '12', '3'));
        $this->assertSame('A', DprProductionCalculator::groupFromKanit('MATSOHE'));
        $this->assertSame('B', DprProductionCalculator::groupFromKanit('Marjoko'));
        $this->assertSame('C', DprProductionCalculator::groupFromKanit('Ramadhan'));
        $this->assertSame('', DprProductionCalculator::groupFromKanit('Unknown'));
    }
}
