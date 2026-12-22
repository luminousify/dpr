<?php

namespace Tests\Feature\Reports;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class ProductMonthlyExportTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_product_monthly_export_streams_genuine_xlsx_with_dynamic_ng_columns(): void
    {
        $admin = $this->createAdminUser();
        $productId = $this->createProduct([
            'kode_product' => 'PM-100',
            'nama_product' => 'Monthly Part',
            'customer' => 'PT. Indonesia Epson Industry',
        ]);
        $bomId = $this->createBom($productId, ['nama_bom' => 'BOM PM']);

        DB::table('t_production_op')->insert([
            'id_production' => 'PM-EXPORT-01',
            'id_bom' => $bomId,
            'tanggal' => '2026-10-12',
            'shift' => '1',
            'mesin' => '2',
            'qty_ok' => 2000,
            'qty_ng' => 25,
            'qty_lt' => 0.5,
            'customer' => 'PT. Indonesia Epson Industry',
        ]);
        DB::table('t_production_op_dl')->insert([
            'id_production' => 'PM-EXPORT-01',
            'nama' => 'SCRATCH',
            'kategori' => 'Appearance',
            'type' => 'NG',
            'satuan' => 'Pcs',
            'qty' => 25,
        ]);

        $this->actingAs($admin, 'admin');

        $res = $this->get('/c_report/report_product_monthly_export?tahun=2026&bulan=10')
            ->assertOk();

        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $res->headers->get('Content-Type'),
        );

        $tmp = tempnam(sys_get_temp_dir(), 'pm_xlsx_');
        $this->assertIsString($tmp);
        file_put_contents($tmp, $res->streamedContent());

        try {
            $wb = IOFactory::load($tmp);
            $sheet = $wb->getActiveSheet();
            $rows = $sheet->toArray();
            $flat = json_encode($rows) ?: '';
            $this->assertStringContainsString('PM-100', $flat);
            $this->assertStringContainsString('SCRATCH', $flat);
        } finally {
            @unlink($tmp);
        }
    }
}
