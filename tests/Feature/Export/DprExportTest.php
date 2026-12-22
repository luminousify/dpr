<?php

namespace Tests\Feature\Export;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class DprExportTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_xlsx_and_csv_exports_and_month_preview_match_contract(): void
    {
        $admin = $this->createAdminUser(['posisi' => 'admin']);
        $productId = $this->createProduct(['kode_product' => 'EXP-100', 'nama_product' => 'Cover Export']);
        $bomId = $this->createBom($productId, ['nama_bom' => 'BOM Export']);

        DB::table('t_production_op')->insert([
            [
                'id_production' => 'EXP-ROW-1',
                'id_bom' => $bomId,
                'tanggal' => '2026-09-10',
                'shift' => '1',
                'mesin' => '2',
                'kanit' => 'Marjoko',
                'group' => 'B',
                'operator' => 'Op Exp',
                'nwt_mp' => 8,
                'ot_mp' => 1,
                'production_time' => 6.5,
                'qty_ok' => 1200,
                'qty_ng' => 10,
                'qty_lt' => 0.5,
                'cek_kanit' => 1,
                'cek_kasi' => 1,
            ],
            [
                'id_production' => 'EXP-ROW-2',
                'id_bom' => $bomId,
                'tanggal' => '2026-09-09',
                'shift' => '1',
                'mesin' => '1',
                'kanit' => 'Marjoko',
                'group' => 'B',
                'operator' => 'Op Exp 2',
                'nwt_mp' => 8,
                'ot_mp' => 0,
                'production_time' => 7.0,
                'qty_ok' => 900,
                'qty_ng' => 0,
                'qty_lt' => 0,
                'cek_kanit' => null,
                'cek_kasi' => null,
            ],
        ]);
        DB::table('t_production_op_dl')->insert([
            'id_production' => 'EXP-ROW-1',
            'nama' => 'FLASH',
            'kategori' => 'Process',
            'type' => 'NG',
            'satuan' => 'Pcs',
            'qty' => 10,
        ]);

        $this->actingAs($admin, 'admin');

        $this->get('/c_export')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('export/index'));

        // Genuine .xlsx export
        $xlsxRes = $this->post('/c_export/index', [
            'export' => '1',
            'month' => '09',
            'year' => '2026',
            'shift' => 'All',
        ])->assertOk();

        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $xlsxRes->headers->get('Content-Type'),
        );

        $tmpFile = tempnam(sys_get_temp_dir(), 'dpr_xlsx_');
        $this->assertIsString($tmpFile);
        file_put_contents($tmpFile, $xlsxRes->streamedContent());

        try {
            $spreadsheet = IOFactory::load($tmpFile);
            $sheet = $spreadsheet->getActiveSheet();
            $this->assertSame('No.', $sheet->getCell('A1')->getValue());
            $this->assertSame('Product ID', $sheet->getCell('J1')->getValue());
            $this->assertSame('Verif. Kasi', $sheet->getCell('CQ1')->getValue());
            // Verified row (EXP-ROW-1, 2026-09-10) sorts BEFORE unverified row (EXP-ROW-2, 2026-09-09)
            $this->assertSame('2026-09-10', $sheet->getCell('B2')->getValue());
            $this->assertSame('EXP-100', $sheet->getCell('J2')->getValue());
            $this->assertEquals(10, $sheet->getCell('AE2')->getValue()); // NG-Flash
            $this->assertEquals(2.0, $sheet->getCell('CA2')->getValue()); // Calc DT = (8+1)-(6.5+0.5)
            $this->assertSame('✓', $sheet->getCell('CP2')->getValue());
            $this->assertSame('✓', $sheet->getCell('CQ2')->getValue());
            $this->assertSame('2026-09-09', $sheet->getCell('B3')->getValue());
        } finally {
            @unlink($tmpFile);
        }

        // UTF-8 BOM CSV export
        $csvRes = $this->post('/c_export/index', [
            'export_csv' => '1',
            'month' => '09',
            'year' => '2026',
            'shift' => 'All',
        ])->assertOk();

        $csvBody = $csvRes->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvBody);
        $this->assertStringContainsString('Product ID', $csvBody);
        $this->assertStringContainsString('EXP-100', $csvBody);

        // Month preview page
        $this->get('/c_export/view_month_data/09/2026/All')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('export/month-preview')
                ->has('rows', 2));
    }
}
