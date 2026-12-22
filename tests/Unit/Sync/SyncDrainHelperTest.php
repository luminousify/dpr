<?php

namespace Tests\Unit\Sync;

use App\Services\Sync\SyncDrainHelper;
use PHPUnit\Framework\TestCase;

class SyncDrainHelperTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function samplePayload(): array
    {
        return [
            'id_production' => '260717043018000BOM001',
            'user' => [
                '0' => [
                    'tanggal' => '2026-07-17',
                    'shift' => '1',
                    'mesin' => 'BOM-MC-01',
                    'id_bom' => 'BOM001',
                    'operator' => 'Budi',
                    'qty_ok' => '100',
                    'qty_ng' => '5',
                    'lot_global' => 'L2026',
                    'nett_prod' => '950',
                    'gross_prod' => '1000',
                    'qty_lt' => '12.5',
                    'qty_lt_minutes' => '750',
                ],
            ],
            'detail' => [
                '0' => ['nama' => 'Scratch', 'kategori' => 'Visual', 'qty' => '3', 'satuan' => 'pcs', 'type' => 'NG'],
                '1' => ['nama' => 'Short', 'kategori' => 'Mold', 'qty' => '2', 'satuan' => 'pcs', 'type' => 'NG'],
            ],
            'detailLT' => [
                '0' => ['nama' => 'Setup', 'kategori' => 'LT', 'qty' => '20', 'satuan' => 'min', 'type' => 'LT'],
            ],
            'ress' => [
                '0' => ['id_product' => 'P001', 'qty' => '950', 'id_bom' => 'BOM001'],
            ],
            'cutting_tools_ids' => ['CT-100', 'CT-200'],
            'runner' => '5',
        ];
    }

    public function test_normalize_payload_ok_and_collapses_numeric_keys(): void
    {
        $r = SyncDrainHelper::normalizePayload($this->samplePayload());

        $this->assertTrue($r['ok']);
        $this->assertSame('260717043018000BOM001', $r['id_production']);
        $this->assertSame([0], array_keys($r['users']));
        $this->assertSame([0, 1], array_keys($r['detail']));
        $this->assertSame(['CT-100', 'CT-200'], $r['cutting_tools_ids']);
        $this->assertSame('5', $r['runner']);
        $this->assertFalse($r['confirm_duplicate']);
        $this->assertArrayHasKey('qty_lt_minutes', $r['users'][0]);
    }

    public function test_normalize_payload_handles_confirm_duplicate_and_missing_sections(): void
    {
        $payload = ['id_production' => '  ID-1  ', 'confirm_duplicate' => '1'];
        $r = SyncDrainHelper::normalizePayload($payload);

        $this->assertTrue($r['ok']);
        $this->assertSame('ID-1', $r['id_production']);
        $this->assertTrue($r['confirm_duplicate']);
        $this->assertSame([], $r['users']);
        $this->assertSame([], $r['detail']);
        $this->assertSame([], $r['detailLT']);
        $this->assertSame([], $r['ress']);
        $this->assertSame([], $r['cutting_tools_ids']);
        $this->assertSame('', $r['runner']);
    }

    public function test_normalize_payload_rejects_missing_or_empty_id_production(): void
    {
        $this->assertFalse(SyncDrainHelper::normalizePayload([])['ok']);
        $this->assertFalse(SyncDrainHelper::normalizePayload(['id_production' => '   '])['ok']);
        $this->assertFalse(SyncDrainHelper::normalizePayload(['id_production' => ['oops']])['ok']);
    }

    public function test_decide_status_applies_duplicate_gate(): void
    {
        $this->assertSame('done', SyncDrainHelper::decideStatus(false, false));
        $this->assertSame('done', SyncDrainHelper::decideStatus(false, true));
        $this->assertSame('duplicate_review', SyncDrainHelper::decideStatus(true, false));
        $this->assertSame('done', SyncDrainHelper::decideStatus(true, true));
    }

    public function test_build_insert_plan_returns_five_groups_in_canonical_order(): void
    {
        $norm = SyncDrainHelper::normalizePayload($this->samplePayload());
        $plan = SyncDrainHelper::buildInsertPlan($norm, 'ID-1', '2026-07-20 10:00:00');

        $this->assertCount(5, $plan);
        $this->assertSame('t_production_op', $plan[0]['table']);
        $this->assertSame('t_production_op_dl', $plan[1]['table']);
        $this->assertSame('t_production_op_dl', $plan[2]['table']);
        $this->assertSame('t_production_op_release', $plan[3]['table']);
        $this->assertSame('t_production_op_cutting_tools_usage', $plan[4]['table']);

        $this->assertSame('ID-1', $plan[0]['rows'][0]['id_production']);
        $this->assertSame('5', $plan[0]['rows'][0]['runner']);
        $this->assertSame('2026-07-20 10:00:00', $plan[0]['rows'][0]['tanggal_input']);
        $this->assertArrayNotHasKey('qty_lt_minutes', $plan[0]['rows'][0]);
        $this->assertSame(12.5, $plan[0]['rows'][0]['qty_lt']);

        $this->assertCount(2, $plan[1]['rows']);
        $this->assertCount(1, $plan[2]['rows']);
        $this->assertSame('5', $plan[3]['rows'][0]['runner']);
        $this->assertSame(
            ['id_production' => 'ID-1', 'cutting_tools_id' => 'CT-100'],
            $plan[4]['rows'][0],
        );
    }
}
