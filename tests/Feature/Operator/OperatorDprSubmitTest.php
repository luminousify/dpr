<?php

namespace Tests\Feature\Operator;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class OperatorDprSubmitTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_operator_portal_pages_and_autocompletes_work(): void
    {
        $op = $this->createOperatorUser(['nama_operator' => 'Siti Op']);
        $productId = $this->createProduct(['kode_product' => 'KP-OP1', 'nama_product' => 'Housing Op']);
        $bomId = $this->createBom($productId, ['nama_bom' => 'BOM Housing Op']);
        $this->createDefectOrLosstime(['nama' => 'FLASH', 'type' => 'NG']);
        $this->createDefectOrLosstime(['nama' => 'SET UP MOLD', 'type' => 'LT', 'satuan' => 'Jam']);
        $this->createCuttingTool(['code' => 'CT-OP-01']);

        $this->actingAs($op, 'operator');

        $this->get('/login_op/input')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('operator/menu'));

        $this->get('/login_op/input_dpr')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('operator/input-dpr'));

        $this->get('/login_op/input_dpr_pwa')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('operator/input-dpr-pwa'));

        $this->get('/c_operator/get_autocomplete?term=Housing')
            ->assertOk()
            ->assertJsonFragment(['id_bom' => (string) $bomId]);

        $this->get('/c_operator/get_autocompleteDefect?term=FLA')
            ->assertOk()
            ->assertJsonFragment(['label' => 'FLASH']);

        $this->get('/c_operator/get_autocompleteLosstime?term=SET')
            ->assertOk()
            ->assertJsonFragment(['label' => 'SET UP MOLD']);

        $this->get('/c_dpr/get_autocomplete_cutting_tools?term=CT-OP')
            ->assertOk()
            ->assertJsonFragment(['label' => 'CT-OP-01']);
    }

    public function test_operator_submit_inserts_production_children_and_blocks_unconfirmed_duplicate(): void
    {
        $op = $this->createOperatorUser(['nama_operator' => 'Dedi Op']);
        $productId = $this->createProduct();
        $bomId = $this->createBom($productId);
        $toolId = $this->createCuttingTool(['code' => 'CT-SUB-1']);

        $this->actingAs($op, 'operator');

        $idProd = '261016080101'.$bomId;
        $payload = [
            'id_production' => $idProd,
            'lot_global' => '26101601A',
            'runner' => '2.5',
            'user' => [[
                'tanggal' => '2026-10-16',
                'shift' => '1',
                'mesin' => '1',
                'id_bom' => (string) $bomId,
                'operator' => 'Dedi Op',
                'kanit' => 'Marjoko',
                'group' => 'B',
                'nwt_mp' => '8',
                'ot_mp' => '0',
                'ct_mc' => '30',
                'ct_mc_aktual' => '30',
                'target_mc' => '1920',
                'qty_ok' => '1500',
                'qty_ng' => '10',
                'qty_lt' => '0.5',
                'qty_lt_minutes' => '30',
                'cavity' => '2',
                'cavity2' => '2',
                'nett_prod' => '29.4',
                'gross_prod' => '31.7',
                'production_time' => '6.5',
                'customer' => 'PT. Indonesia Epson Industry',
                'pic' => 'Dedi Op',
            ]],
            'detail' => [[
                'nama' => 'SCRATCH',
                'kategori' => 'Appearance',
                'qty' => '10',
                'satuan' => 'Pcs',
                'type' => 'NG',
            ]],
            'detailLT' => [[
                'nama' => 'SET UP MOLD',
                'kategori' => 'Setting',
                'qty' => '0.5',
                'satuan' => 'Jam',
                'type' => 'LT',
            ]],
            'ress' => [[
                'id_product' => (string) $productId,
                'id_bom' => (string) $bomId,
                'qty' => '1500',
            ]],
            'cutting_tools_ids' => [(string) $toolId],
        ];

        $this->post('/c_operator/add', $payload)
            ->assertRedirect('/c_operator/hasil_input/'.$idProd);

        $this->assertDatabaseHas('t_production_op', [
            'id_production' => $idProd,
            'nett_prod' => 29,
            'gross_prod' => 32,
        ]);
        $this->assertSame(2, DB::table('t_production_op_dl')->where('id_production', $idProd)->count());
        $this->assertDatabaseHas('t_production_op_release', ['id_production' => $idProd, 'id_product' => $productId]);
        $this->assertDatabaseHas('t_production_op_cutting_tools_usage', [
            'id_production' => $idProd,
            'cutting_tools_id' => $toolId,
        ]);

        // Receipt page renders
        $this->get('/c_operator/hasil_input/'.$idProd)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('operator/receipt'));

        // Unconfirmed duplicate for same tanggal+mesin+shift+id_bom is rejected
        $payload2 = $payload;
        $payload2['id_production'] = '261016080202'.$bomId;
        $this->post('/c_operator/add', $payload2)
            ->assertRedirect('/login_op/input_dpr')
            ->assertSessionHas('gagal');

        $this->assertDatabaseMissing('t_production_op', ['id_production' => $payload2['id_production']]);

        // Confirmed duplicate succeeds
        $payload2['confirm_duplicate'] = '1';
        $this->post('/c_operator/add', $payload2)
            ->assertRedirect('/c_operator/hasil_input/'.$payload2['id_production']);
        $this->assertDatabaseHas('t_production_op', ['id_production' => $payload2['id_production']]);
    }
}
