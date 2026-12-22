<?php

namespace Tests\Feature\Master;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class MasterCrudTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_master_supply_crud_and_legacy_turunan_redirect_alias(): void
    {
        $admin = $this->createAdminUser();
        $this->actingAs($admin, 'admin');

        // Legacy alias redirects cleanly to c_new/master_supply
        $this->get('/c_new/master_turunan_material')
            ->assertRedirect('/c_new/master_supply');

        // Add via allowlisted c_new/Add
        $this->post('/c_new/Add/master_supply/master_supply', [
            'simpan' => 'Simpan',
            'user' => [[
                'kode_product' => " SUP-001\r\n",
                'nama_product' => 'Material Supply A',
                'atas' => 50,
                'bawah' => 10,
            ]],
        ])->assertRedirect('/c_new/master_supply');

        $row = DB::table('master_supply')->where('kode_product', 'SUP-001')->first();
        $this->assertNotNull($row);
        $this->assertSame('Material Supply A', $row->nama_product);

        // Update via c_new/update_master_supply
        $this->post('/c_new/update_master_supply', [
            'id' => $row->id,
            'kode_product' => 'SUP-001',
            'nama_product' => 'Material Supply A Updated',
            'atas' => 80,
            'bawah' => 15,
        ])->assertRedirect('/c_new/master_supply');

        $this->assertDatabaseHas('master_supply', [
            'id' => $row->id,
            'nama_product' => 'Material Supply A Updated',
            'atas' => 80,
        ]);

        // Delete via allowlisted c_new/Delete
        $this->get('/c_new/Delete/master_supply/master_supply/id/'.$row->id)
            ->assertRedirect('/c_new/master_supply');

        $this->assertDatabaseMissing('master_supply', ['id' => $row->id]);
    }

    public function test_generic_master_delete_rejects_non_allowlisted_table(): void
    {
        $admin = $this->createAdminUser();
        $this->actingAs($admin, 'admin');

        $this->get('/c_new/Delete/master_product/t_production_op/id_production_op/1')
            ->assertForbidden();
    }

    public function test_fixed_ci3_master_bugs_mesin_act_and_get_max_bom(): void
    {
        $admin = $this->createAdminUser();
        $this->actingAs($admin, 'admin');

        $productId = $this->createProduct();
        $bomId = $this->createBom($productId);
        $this->createMachine();

        // CI3 defect #1: master_mesinAct previously loaded nonexistent Mm_model
        $this->get('/c_new/master_mesinAct/no')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('master/machines/form')
                ->has('machine_names'));

        // CI3 defect #2: getMax_bom previously read $row->nomor instead of $row->id_bom
        $this->get('/c_new/getMax_bom')
            ->assertOk()
            ->assertExactJson([$bomId + 1]);
    }

    public function test_master_product_bom_defect_kategori_and_cutting_tools_crud(): void
    {
        $admin = $this->createAdminUser();
        $this->actingAs($admin, 'admin');

        $productId = $this->createProduct(['kode_product' => 'PROD-DUP-1']);

        // Duplicate product check
        $this->post('/c_new/cek_kode_product', ['kode_product' => 'PROD-DUP-1'])
            ->assertOk()
            ->assertJson(['exists' => true]);

        // Toggle product discontinue status
        $this->post('/c_new/update_discontinue_status', [
            'id_product' => $productId,
            'discontinue' => 1,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('t_product', ['id_product' => $productId, 'discontinue' => 1]);

        // Defect category JSON endpoints
        $this->post('/c_new/add_kategori_defect', ['nama_kategori' => 'SurfaceTest'])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->get('/c_new/get_kategori_defect')
            ->assertOk()
            ->assertJsonStructure(['categories']);

        // Cutting tool add/edit/update/delete
        $this->post('/c_new/add_cutting_tool', [
            'code' => 'CT-UNIT-01',
            'code_group' => 'G1',
        ])->assertRedirect('/c_new/cutting_tools');

        $tool = DB::table('cutting_tools')->where('code', 'CT-UNIT-01')->first();
        $this->assertNotNull($tool);

        $this->get('/c_new/edit_cutting_tool/'.$tool->id)
            ->assertOk()
            ->assertJson(['code' => 'CT-UNIT-01']);

        $this->post('/c_new/update_cutting_tool', [
            'id' => $tool->id,
            'code' => 'CT-UNIT-02',
            'code_group' => 'G2',
        ])->assertRedirect('/c_new/cutting_tools');

        $this->assertDatabaseHas('cutting_tools', ['id' => $tool->id, 'code' => 'CT-UNIT-02']);

        $this->get('/c_new/delete_cutting_tool/'.$tool->id)
            ->assertRedirect('/c_new/cutting_tools');

        $this->assertDatabaseMissing('cutting_tools', ['id' => $tool->id]);
    }
}
