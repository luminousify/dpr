<?php

namespace Tests\Unit\Export;

use App\Services\Export\DprExportMapper;
use PHPUnit\Framework\TestCase;

class DprExportMapperTest extends TestCase
{
    public function test_headers_and_mapped_row_have_identical_column_count_and_calc_dt(): void
    {
        $headers = DprExportMapper::headers();
        $row = DprExportMapper::mapRow(1, [
            'tanggal' => '2026-10-16',
            'mesin' => '2',
            'shift' => '1',
            'group' => 'A',
            'nwt_mp' => 8,
            'production_time' => 6.5,
            'ot_mp' => 1,
            'qty_lt' => 0.5,
            'kode_product' => 'KP-1',
            'nama_product' => 'Part A',
            'lot_global' => '26101602A',
            'tooling' => 1,
            'qty_ok' => 1200,
            'target_mc' => 1500,
            'qty_ng' => 10,
            'ct_mc' => 30,
            'ct_mc_aktual' => 29,
            'nett_prod' => 28,
            'gross_prod' => 31,
            'flash' => 10,
            'cek_kanit' => 1,
            'cek_kasi' => 0,
        ]);

        $this->assertCount(count($headers), $row);
        $this->assertSame('No.', $headers[0]);
        $this->assertSame('Verif. Kasi', $headers[count($headers) - 1]);

        $calcDtIdx = array_search('Calc DT', $headers, true);
        $this->assertIsInt($calcDtIdx);
        // (8 + 1) - (6.5 + 0.5) = 2.0
        $this->assertSame(2.0, $row[$calcDtIdx]);

        $this->assertSame('✓', $row[count($row) - 2]);
        $this->assertSame('', $row[count($row) - 1]);
    }

    public function test_sort_rows_orders_by_cek_kanit_desc_tanggal_asc_mesin_asc(): void
    {
        $sorted = DprExportMapper::sortRows([
            ['cek_kanit' => 0, 'tanggal' => '2026-10-15', 'mesin' => '1'],
            ['cek_kanit' => 1, 'tanggal' => '2026-10-16', 'mesin' => '3'],
            ['cek_kanit' => 1, 'tanggal' => '2026-10-16', 'mesin' => '1'],
            ['cek_kanit' => 1, 'tanggal' => '2026-10-15', 'mesin' => '2'],
        ]);

        $this->assertSame('2026-10-15', $sorted[0]['tanggal']);
        $this->assertSame('1', $sorted[1]['mesin']);
        $this->assertSame('3', $sorted[2]['mesin']);
        $this->assertSame(0, $sorted[3]['cek_kanit']);
    }
}
