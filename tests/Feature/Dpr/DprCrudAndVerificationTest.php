<?php

namespace Tests\Feature\Dpr;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class DprCrudAndVerificationTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_dpr_list_scopes_by_kanit_role_while_admin_sees_all(): void
    {
        $admin = $this->createAdminUser(['posisi' => 'admin', 'nama_actor' => 'Admin Boss']);
        $kanit = $this->createAdminUser([
            'user_name' => 'kanit_marjoko',
            'posisi' => 'kanit',
            'nama_actor' => 'Marjoko',
        ]);
        $productId = $this->createProduct();
        $bomId = $this->createBom($productId);

        DB::table('t_production_op')->insert([
            [
                'id_production' => 'DPR-SCOPE-A',
                'id_bom' => $bomId,
                'tanggal' => '2026-10-20',
                'shift' => '1',
                'mesin' => '1',
                'kanit' => 'Marjoko',
                'operator' => 'Op A',
                'qty_ok' => 500,
                'qty_ng' => 5,
                'qty_lt' => 0.5,
                'nwt_mp' => 8,
                'ot_mp' => 0,
                'production_time' => 6.0,
                'ct_mc' => 30,
                'gross_prod' => 35,
            ],
            [
                'id_production' => 'DPR-SCOPE-B',
                'id_bom' => $bomId,
                'tanggal' => '2026-10-20',
                'shift' => '1',
                'mesin' => '2',
                'kanit' => 'Suroto',
                'operator' => 'Op B',
                'qty_ok' => 600,
                'qty_ng' => 0,
                'qty_lt' => 0,
                'nwt_mp' => 8,
                'ot_mp' => 0,
                'production_time' => 6.5,
                'ct_mc' => 30,
                'gross_prod' => 31,
            ],
        ]);

        // Kanit sees only Marjoko's row
        $this->actingAs($kanit, 'admin')
            ->post('/c_dpr/dpr', [
                'show' => '1',
                'tanggal_dari' => '2026-10-20',
                'tanggal_sampai' => '2026-10-20',
                'shift' => 'All',
            ])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dpr/index')
                ->has('rows', 1)
                ->where('rows.0.id_production', 'DPR-SCOPE-A'));

        // Admin sees both rows
        $this->actingAs($admin, 'admin')
            ->post('/c_dpr/dpr', [
                'show' => '1',
                'tanggal_dari' => '2026-10-20',
                'tanggal_sampai' => '2026-10-20',
                'shift' => 'All',
            ])
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dpr/index')
                ->has('rows', 2));
    }

    public function test_admin_dpr_create_edit_inline_details_verifications_and_delete(): void
    {
        $admin = $this->createAdminUser(['posisi' => 'Kasie', 'nama_actor' => 'Kasie Test']);
        $productId = $this->createProduct();
        $bomId = $this->createBom($productId);
        $tool1 = $this->createCuttingTool(['code' => 'CT-DPR-1']);
        $tool2 = $this->createCuttingTool(['code' => 'CT-DPR-2']);

        $this->actingAs($admin, 'admin');

        $this->get('/c_dpr/add_dpr')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('dpr/create'));

        $idProd = 'DPR-ADM-001';
        $this->post('/c_dpr/add', [
            'id_production' => $idProd,
            'lotGlobalSave' => '26102101A',
            'runner' => '1.2',
            'user' => [[
                'tanggal' => '2026-10-21',
                'shift' => '1',
                'mesin' => '1',
                'id_bom' => (string) $bomId,
                'operator' => 'Op Admin',
                'kanit' => 'Marjoko',
                'group' => 'B',
                'nwt_mp' => '8',
                'ot_mp' => '0',
                'ct_mc' => '30',
                'ct_mc_aktual' => '30',
                'qty_ok' => '1000',
                'qty_ng' => '0',
                'qty_lt' => '0',
                'nett_prod' => '28.6',
                'gross_prod' => '32.4',
                'production_time' => '6.5',
            ]],
            'cutting_tools_id' => [(string) $tool1],
        ])->assertRedirect('/c_dpr/dpr');

        $this->assertDatabaseHas('t_production_op', [
            'id_production' => $idProd,
            'nett_prod' => 29,
            'gross_prod' => 32,
        ]);

        // Add inline NG and LT details
        $this->post('/c_new/add_table_ng', [
            'id_production' => $idProd,
            'nama' => 'FLASH',
            'kategori' => 'Process',
            'type' => 'NG',
            'satuan' => 'Pcs',
            'qty' => 12,
        ])->assertOk();

        $this->post('/c_new/add_table_lt', [
            'id_production' => $idProd,
            'nama' => 'SET UP MOLD',
            'kategori' => 'Setting',
            'type' => 'LT',
            'satuan' => 'Jam',
            'qty' => 0.5,
        ])->assertOk();

        $this->get('/c_new/loadNG/'.$idProd)
            ->assertOk()
            ->assertJsonFragment(['nama' => 'FLASH']);

        $this->get('/c_new/loadLT/'.$idProd)
            ->assertOk()
            ->assertJsonFragment(['nama' => 'SET UP MOLD']);

        // Reject invalid detail type in delete_detail_dl
        $dlRow = DB::table('t_production_op_dl')->where('id_production', $idProd)->where('type', 'NG')->first();
        $this->assertNotNull($dlRow);

        $this->get('/c_new/delete_detail_dl/'.$dlRow->id_DL.'/'.$idProd.'/INVALID')
            ->assertNotFound();

        $this->get('/c_new/delete_detail_dl/'.$dlRow->id_DL.'/'.$idProd.'/NG')
            ->assertRedirect('/c_new/edit_production_reporting_op/'.$idProd);

        $this->assertDatabaseHas('t_production_op', [
            'id_production' => $idProd,
            'qty_ng' => 0,
        ]);

        // Edit DPR and sync cutting tools (replace tool1 with tool2)
        $this->get('/c_new/edit_production_reporting_op/'.$idProd)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('dpr/edit'));

        $this->post('/c_new/edit_dpr_online', [
            'id_production' => $idProd,
            'user' => [[
                'qty_ok' => '1100',
                'nett_prod' => '27.2',
                'gross_prod' => '33.8',
                'keterangan' => 'Updated by admin',
            ]],
            'cutting_tools_ids' => [(string) $tool2],
        ])->assertRedirect('/c_dpr/dpr');

        $this->assertDatabaseHas('t_production_op', [
            'id_production' => $idProd,
            'qty_ok' => 1100,
            'nett_prod' => 27,
            'gross_prod' => 34,
            'keterangan' => 'Updated by admin',
        ]);
        $this->assertDatabaseMissing('t_production_op_cutting_tools_usage', [
            'id_production' => $idProd,
            'cutting_tools_id' => $tool1,
        ]);
        $this->assertDatabaseHas('t_production_op_cutting_tools_usage', [
            'id_production' => $idProd,
            'cutting_tools_id' => $tool2,
        ]);

        // Verify Kanit & Verify Kasi
        $prodRow = DB::table('t_production_op')->where('id_production', $idProd)->first();
        $this->assertNotNull($prodRow);

        $this->post('/c_dpr/update_verif_kanit/'.$prodRow->id_production_op)
            ->assertRedirect('/c_dpr/dpr');
        $this->assertDatabaseHas('t_production_op', ['id_production' => $idProd, 'cek_kanit' => 1]);

        $this->get('/c_dpr/verifikasi_dpr_by_kasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('dpr/verifikasi-kasi'));

        $this->post('/c_dpr/edit_verif_bykasi', [
            'tanggal' => '2026-10-21',
            'shift' => '1',
            'pic_kasi' => 'Kasie Test',
        ])->assertRedirect('/c_dpr/dpr');
        $this->assertDatabaseHas('t_production_op', [
            'id_production' => $idProd,
            'cek_kasi' => 1,
            'pic_kasi' => 'Kasie Test',
        ]);

        // View DPR routes
        $this->get('/c_dpr/view_dpr/'.$idProd)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('dpr/show'));
        $this->get('/c_new/view_production_reporting_op/'.$idProd)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('dpr/show'));

        // Delete DPR removes parent + children + cutting tools
        $this->get('/c_new/del_production_reporting_op/'.$idProd)
            ->assertRedirect('/c_dpr/dpr');

        $this->assertDatabaseMissing('t_production_op', ['id_production' => $idProd]);
        $this->assertDatabaseMissing('t_production_op_dl', ['id_production' => $idProd]);
        $this->assertDatabaseMissing('t_production_op_cutting_tools_usage', ['id_production' => $idProd]);
    }
}
