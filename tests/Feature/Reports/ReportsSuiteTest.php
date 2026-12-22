<?php

namespace Tests\Feature\Reports;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class ReportsSuiteTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_dpr_reports_and_printable_ng_views_render(): void
    {
        $admin = $this->createAdminUser(['posisi' => 'admin']);
        $productId = $this->createProduct(['kode_product' => 'RPT-001', 'nama_product' => 'Housing Report']);
        $bomId = $this->createBom($productId, ['nama_bom' => 'BOM Report']);

        DB::table('t_production_op')->insert([
            'id_production' => 'RPT-PROD-1',
            'id_bom' => $bomId,
            'tanggal' => '2026-10-15',
            'shift' => '1',
            'mesin' => '1',
            'kanit' => 'Marjoko',
            'operator' => 'Op Report',
            'nwt_mp' => 8,
            'ot_mp' => 0,
            'ct_mc' => 30,
            'ct_mc_aktual' => 31,
            'qty_ok' => 1200,
            'qty_ng' => 15,
            'qty_lt' => 0.5,
            'nett_prod' => 29,
            'gross_prod' => 33,
            'production_time' => 6.5,
            'customer' => 'PT. Indonesia Epson Industry',
        ]);
        DB::table('t_production_op_dl')->insert([
            [
                'id_production' => 'RPT-PROD-1',
                'nama' => 'FLASH',
                'kategori' => 'Process',
                'type' => 'NG',
                'satuan' => 'Pcs',
                'qty' => 15,
            ],
            [
                'id_production' => 'RPT-PROD-1',
                'nama' => 'SET UP MOLD',
                'kategori' => 'Setting',
                'type' => 'LT',
                'satuan' => 'Jam',
                'qty' => 0.5,
            ],
        ]);

        $this->actingAs($admin, 'admin');

        $this->get('/c_dpr/report/qty_ok/OK')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('reports/production-summary'));

        $this->get('/c_dpr/report/qty_ng/Total%20Dispose')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('reports/production-summary')
                ->where('name', 'Total Dispose'));

        $this->get('/c_dpr/productivity')->assertOk();
        $this->get('/c_dpr/productivity_detail')->assertOk();
        $this->get('/c_dpr/productivity_detail_by_part_by_month')->assertOk();
        $this->get('/c_dpr/view_detail_worst_nett/RPT-001/10')->assertOk();
        $this->get('/c_dpr/view_detail_worst_gross/RPT-001/10')->assertOk();
        $this->get('/c_dpr/view_detail_bypart/RPT-001/10')->assertOk();

        $this->get('/c_dpr/print_ng_report?date=2026-10-15')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('reports/print-ng-daily')
                ->has('rows', 1));

        $this->get('/c_dpr/print_ng_monthly_report?month=2026-10')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('reports/print-ng-monthly')
                ->has('rows', 1));
    }

    public function test_global_report_suite_renders_and_drops_debug_route(): void
    {
        $admin = $this->createAdminUser(['posisi' => 'admin']);
        $this->actingAs($admin, 'admin');

        $routes = [
            '/c_report/productivity',
            '/c_report/productivity_quartal',
            '/c_report/annual_productivity',
            '/c_report/productivity_detail',
            '/c_report/productivity_detail_by_part_by_month',
            '/c_report/summary_prod_by_part',
            '/c_report/worst_gross_nett',
            '/c_report/productivity_by_month',
            '/c_report/productivity_by_part_by_machine_by_month',
            '/c_report/view_detail_worst_nett/KP-1/10',
            '/c_report/view_detail_worst_gross/KP-1/10',
            '/c_report/view_detail_bypart/KP-1/10',
            '/c_report/sevendata',
            '/c_report/productionPPM',
            '/c_report/production_qty_quartal',
            '/c_report/production_qty_ppm_detail',
            '/c_report/worst_defect_by_ppm',
            '/c_report/efesiencyMesin',
            '/c_report/defect',
            '/c_report/view_detail_ng/Process/10',
            '/c_report/view_detail_ng_byproduct/KP-1/2026/10',
            '/c_report/view_detail_ng_bykategori/FLASH/10',
            '/c_report/losstime',
            '/c_report/view_detail_lt/Setting/10',
            '/c_report/view_detail_lt_byproduct/KP-1/10',
            '/c_report/view_detail_lt_bykategori/SET%20UP%20MOLD/10',
            '/c_report/view_detail_lt_byproduct_byname/KP-1/SET%20UP%20MOLD/10',
            '/c_report/analis',
            '/c_report/kanit_perform',
            '/c_report/detail_ng/2026-10-01/2026-10-31/Marjoko',
            '/c_report/detail_lt/2026-10-01/2026-10-31/Marjoko',
            '/c_report/report_akunting',
            '/c_report/report_qty_by_cust',
            '/c_report/report_qty_by_cust_yearly',
            '/c_report/reportCT',
            '/c_report/reportCTDetail',
            '/c_report/cutting_tool',
            '/c_report/report_daily_ok',
            '/c_report/report_product_monthly',
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertOk();
        }

        // Dropped debug endpoint must return 404
        $this->get('/c_report/debug_cutting_tool_data')->assertNotFound();
    }
}
