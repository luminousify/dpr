<?php

namespace Tests\Unit\Sync;

use App\Services\Dpr\DprBatchBuilder;
use PHPUnit\Framework\TestCase;

class DprBatchBuilderTest extends TestCase
{
    public function test_build_production_op_rows_merges_extra_fields_into_each_user(): void
    {
        $users = [
            ['operator' => 'A', 'qty_ok' => 10],
            ['operator' => 'B', 'qty_ok' => 20],
        ];
        $extra = [
            'lot_global' => 'L1',
            'tanggal_input' => '2026-07-17 08:00:00',
            'runner' => 'R1',
            'id_production' => 'ID1',
        ];

        $rows = DprBatchBuilder::buildProductionOpRows($users, $extra);

        $this->assertCount(2, $rows);
        $this->assertSame('A', $rows[0]['operator']);
        $this->assertSame('ID1', $rows[0]['id_production']);
        $this->assertSame('L1', $rows[0]['lot_global']);
        $this->assertSame('B', $rows[1]['operator']);
        $this->assertSame('ID1', $rows[1]['id_production']);
    }

    public function test_build_production_op_rows_strips_qty_lt_minutes_transient_field(): void
    {
        $users = [
            ['operator' => 'A', 'qty_lt_minutes' => 90, 'qty_ok' => 5],
        ];

        $rows = DprBatchBuilder::buildProductionOpRows($users, []);

        $this->assertArrayNotHasKey('qty_lt_minutes', $rows[0]);
    }

    public function test_build_production_op_rows_normalizes_qty_lt_to_float(): void
    {
        $users = [
            ['qty_lt' => '12.5'],
            ['qty_lt' => 'not-a-number'],
        ];

        $rows = DprBatchBuilder::buildProductionOpRows($users, []);

        $this->assertSame(12.5, $rows[0]['qty_lt']);
        $this->assertSame(0.0, $rows[1]['qty_lt']);
    }

    public function test_build_production_op_rows_extra_fields_override_row_fields(): void
    {
        $users = [
            ['id_production' => 'STALE', 'operator' => 'A'],
        ];
        $extra = ['id_production' => 'CORRECT'];

        $rows = DprBatchBuilder::buildProductionOpRows($users, $extra);

        $this->assertSame('CORRECT', $rows[0]['id_production']);
    }

    public function test_build_production_op_rows_empty_input_returns_empty_array(): void
    {
        $this->assertSame(
            [],
            DprBatchBuilder::buildProductionOpRows([], ['id_production' => 'X']),
        );
    }

    public function test_build_production_op_rows_skips_non_array_entries(): void
    {
        $users = [['operator' => 'A'], 'garbage', null, 42];
        $rows = DprBatchBuilder::buildProductionOpRows($users, ['id_production' => 'X']);

        $this->assertCount(1, $rows);
        $this->assertSame('A', $rows[0]['operator']);
    }

    public function test_build_production_op_rows_strips_approval_and_unknown_columns(): void
    {
        $users = [
            [
                'operator' => 'A',
                'qty_ok' => 100,
                'cek_kanit' => 1,
                'cek_kasi' => 1,
                'pic_kasi' => 'Evil',
                'id_production_op' => 999,
                'injected_col' => 'bad',
            ],
        ];

        $rows = DprBatchBuilder::buildProductionOpRows($users, ['id_production' => 'P1']);

        $this->assertArrayNotHasKey('cek_kanit', $rows[0]);
        $this->assertArrayNotHasKey('cek_kasi', $rows[0]);
        $this->assertArrayNotHasKey('pic_kasi', $rows[0]);
        $this->assertArrayNotHasKey('id_production_op', $rows[0]);
        $this->assertArrayNotHasKey('injected_col', $rows[0]);
        $this->assertSame('P1', $rows[0]['id_production']);
    }

    public function test_build_child_rows_merges_extra_fields(): void
    {
        $items = [
            ['nama' => 'DL1', 'qty' => 3],
            ['nama' => 'DL2', 'qty' => 4],
        ];
        $extra = ['id_production' => 'ID1'];

        $rows = DprBatchBuilder::buildChildRows($items, $extra);

        $this->assertCount(2, $rows);
        $this->assertSame('DL1', $rows[0]['nama']);
        $this->assertSame('ID1', $rows[0]['id_production']);
        $this->assertSame('DL2', $rows[1]['nama']);
    }

    public function test_build_child_rows_extra_overrides_row_field(): void
    {
        $items = [['id_production' => 'STALE', 'nama' => 'X']];
        $extra = ['id_production' => 'CORRECT', 'runner' => 'R1'];

        $rows = DprBatchBuilder::buildChildRows($items, $extra);

        $this->assertSame('CORRECT', $rows[0]['id_production']);
        $this->assertSame('R1', $rows[0]['runner']);
    }

    public function test_build_child_rows_empty_input_returns_empty_array(): void
    {
        $this->assertSame([], DprBatchBuilder::buildChildRows([], []));
    }

    public function test_build_child_rows_skips_non_array_entries(): void
    {
        $items = [['nama' => 'ok'], 'nope', null];
        $rows = DprBatchBuilder::buildChildRows($items, ['id_production' => 'X']);

        $this->assertCount(1, $rows);
    }

    public function test_build_cutting_tools_rows_builds_pairs(): void
    {
        $ids = ['7', '12', '15'];
        $rows = DprBatchBuilder::buildCuttingToolsRows($ids, 'PROD-1');

        $this->assertCount(3, $rows);
        $this->assertSame(['id_production' => 'PROD-1', 'cutting_tools_id' => '7'], $rows[0]);
        $this->assertSame(['id_production' => 'PROD-1', 'cutting_tools_id' => '15'], $rows[2]);
    }

    public function test_build_cutting_tools_rows_empty_returns_empty(): void
    {
        $this->assertSame([], DprBatchBuilder::buildCuttingToolsRows([], 'PROD-1'));
    }

    public function test_build_cutting_tools_rows_skips_non_scalar(): void
    {
        $ids = ['7', ['oops'], null, ''];
        $rows = DprBatchBuilder::buildCuttingToolsRows($ids, 'PROD-1');

        $this->assertCount(1, $rows);
        $this->assertSame('7', $rows[0]['cutting_tools_id']);
    }
}
