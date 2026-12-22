<?php

namespace Tests\Feature\Operations;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class OperationsSuiteTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_machine_routes_total_mp_year_guard_and_allowlisted_delete(): void
    {
        $admin = $this->createAdminUser();
        $productId = $this->createProduct();
        $bomId = $this->createBom($productId);

        DB::table('t_no_mesin')->insert([
            'no_mesin' => 99,
            'tonnase' => 120,
            'divisi' => 'INJECTION',
            'aktif' => 1,
            'line' => 'A',
        ]);

        $this->actingAs($admin, 'admin');

        $this->get('/c_machine')->assertOk()->assertInertia(fn (Assert $p) => $p->component('machine/index'));
        $this->get('/c_machine/index')->assertOk();
        $this->get('/c_machine/machine_use')->assertOk();
        $this->get('/c_machine/layar')->assertOk();
        $this->get('/c_machine/view_detail_layar/2026-10-16/99')->assertOk();
        $this->get('/c_machine/addNew')->assertOk();
        $this->get('/c_machine/add_family_mold')->assertOk();

        // Previous year total_mp must be rejected
        $prevYear = (int) date('Y') - 1;
        $this->post('/c_machine/add_totalMP', [
            'user' => [[
                'tanggal' => "{$prevYear}-06-01",
                'shift' => 1,
                'line' => 'A',
                'total' => 10,
            ]],
        ])->assertRedirect('/c_machine/index')->assertSessionHas('error');

        $this->assertDatabaseMissing('total_mp', ['tanggal' => "{$prevYear}-06-01"]);

        // Current year total_mp succeeds
        $currYear = date('Y');
        $this->post('/c_machine/add_totalMP', [
            'user' => [[
                'tanggal' => "{$currYear}-06-01",
                'shift' => 1,
                'line' => 'A',
                'total' => 12,
            ]],
        ])->assertRedirect('/c_machine/index');

        $this->assertDatabaseHas('total_mp', ['tanggal' => "{$currYear}-06-01", 'total' => 12]);

        // Allowlisted generic delete rejects disallowed table
        $this->delete('/c_machine/delete/user/id/1')->assertNotFound();

        // Fixed getTonaseMachine returns JSON array
        $this->post('/c_machine/getTonaseMachine', ['searchTerm' => '120'])
            ->assertOk()
            ->assertJsonFragment(['text' => '120']);

        // Add machine_use & edit & delete
        $this->post('/c_machine/add', [
            'user' => [[
                'tanggal' => "{$currYear}-06-02",
                'group' => 'A',
                'shift' => 1,
                'no_mesin' => 99,
                'tonnase' => 120,
                'id_bom' => $bomId,
                'running' => 1,
                'line' => 'A',
            ]],
        ])->assertRedirect('/c_machine/index');

        $mu = DB::table('machine_use')->where('no_mesin', 99)->where('tanggal', "{$currYear}-06-02")->first();
        $this->assertNotNull($mu);

        $this->get('/c_machine/edit/'.$mu->id_machine_use)->assertOk();
        $this->post('/c_machine/edit_proses/'.$mu->id_machine_use, ['keterangan' => 'Updated MC'])
            ->assertRedirect('/c_machine/index');
        $this->assertDatabaseHas('machine_use', ['id_machine_use' => $mu->id_machine_use, 'keterangan' => 'Updated MC']);

        $this->delete('/c_machine/delete_machine_use/'.$mu->id_machine_use)
            ->assertRedirect('/c_machine/index');
        $this->assertDatabaseMissing('machine_use', ['id_machine_use' => $mu->id_machine_use]);
    }

    public function test_production_plan_crud_fixed_tonase_and_excel_imports(): void
    {
        $admin = $this->createAdminUser();
        DB::table('t_no_mesin')->insert([
            'no_mesin' => 88,
            'tonnase' => 160,
            'divisi' => 'INJECTION',
            'aktif' => 1,
            'line' => 'B',
        ]);

        $this->actingAs($admin, 'admin');

        $this->get('/c_production_plan/production_plan')->assertOk();
        $this->get('/c_production_plan/production_planAct')->assertOk();

        // Fixed getTonaseMachine (CI3 had undefined $portdata)
        $this->get('/c_production_plan/getTonaseMachine?searchTerm=160')
            ->assertOk()
            ->assertJsonFragment(['text' => '160']);

        // Allowlisted CRUD rejects non-prod_plan_harian table
        $this->delete('/c_production_plan/Delete/production_plan/user/id/1')->assertNotFound();

        $this->post('/c_production_plan/Add/prod_plan_harian/production_plan', [
            'simpan' => '1',
            'user' => [[
                'tanggal' => '2026-10-25',
                'kode_produk' => 'PP-01',
                'nama_produk' => 'Part Plan',
                'material_name' => 'ABS',
                'prod_qty' => '500',
                'no_mesin' => '88',
                'tonnase' => '160',
                'ct_mesin' => '25',
            ]],
        ])->assertRedirect('/c_production_plan/production_plan');

        $this->assertDatabaseHas('prod_plan_harian', ['kode_produk' => 'PP-01', 'no_mesin' => '88']);

        // Build row-4 Excel workbook and import
        $wb = new Spreadsheet;
        $sheet = $wb->getActiveSheet();
        $sheet->setCellValue('A4', '2026-10-26');
        $sheet->setCellValue('B4', 'PP-XLS-4');
        $sheet->setCellValue('C4', 'Part Excel Row4');
        $sheet->setCellValue('D4', 'PP');
        $sheet->setCellValue('E4', '1000');
        $sheet->setCellValue('F4', '88');
        $sheet->setCellValue('G4', '160');
        $sheet->setCellValue('H4', '30');
        $sheet->setCellValue('I4', '07:00:00');
        $sheet->setCellValue('J4', '15:00:00');
        $sheet->setCellValue('K4', 'A');
        $sheet->setCellValue('L4', 'INJECTION');

        $tmpXlsx = tempnam(sys_get_temp_dir(), 'pp_row4_').'.xlsx';
        (new Xlsx($wb))->save($tmpXlsx);

        try {
            $upload = new UploadedFile($tmpXlsx, 'plan.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
            $this->post('/c_production_plan/import_excel', ['file' => $upload])
                ->assertRedirect('/c_production_plan/production_plan');
        } finally {
            @unlink($tmpXlsx);
        }

        $this->assertDatabaseHas('prod_plan_harian', ['kode_produk' => 'PP-XLS-4', 'tanggal' => '2026-10-26']);
    }

    public function test_material_transaction_runner_inventory_and_transaksi_routes(): void
    {
        $admin = $this->createAdminUser();
        $productId = $this->createProduct(['kode_product' => 'MAT-01', 'nama_product' => 'Part Mat']);
        $this->actingAs($admin, 'admin');

        $this->get('/c_material_transaction/material_transaction')->assertOk();
        $this->get('/c_material_transaction/material_transactionAct')->assertOk();
        $this->get('/c_material_transaction/addition_supply_material')->assertOk();
        $this->get('/c_material_transaction/report_material_transaction_by_machine')->assertOk();
        $this->get('/c_material_transaction/report_material_transaction_by_part')->assertOk();
        $this->get('/c_material_transaction/report_material_transaction_by_material')->assertOk();

        // Allowlisted insert on material_transaction
        $this->post('/c_material_transaction/Add/material_transaction/material_transaction', [
            'simpan' => '1',
            'user' => [[
                'tanggal' => '2026-10-27',
                'no_mesin' => 1,
                'kode_produk' => 'MAT-01',
                'nama_produk' => 'Part Mat',
                'material' => 'ABS',
                'virgin' => '25',
                'regrind' => '5',
            ]],
        ])->assertRedirect('/c_material_transaction/material_transaction');

        $this->assertDatabaseHas('material_transaction', ['kode_produk' => 'MAT-01', 'material' => 'ABS']);

        // Runner, Inventory, Transaksi
        $this->get('/c_runner/runner')->assertOk();
        $this->get('/c_runner/supply_material')->assertOk();
        $this->get('/c_runner/edit_runner/2026-10-27/MAT-01/1')->assertOk();
        $this->delete('/c_runner/Delete/supply_material/user/id/1')->assertNotFound();

        $this->get('/c_inventory')->assertOk();
        $this->get('/c_inventory/view_detail_prod/'.$productId)->assertOk();
        $this->get('/c_inventory/view_analisis/'.$productId)->assertOk();

        $this->get('/c_transaksi/receiving')->assertOk();
        $this->get('/c_transaksi/shipping')->assertOk();
    }
}
