<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class GuardrailsTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_unauthenticated_requests_redirect_or_return_401(): void
    {
        $this->get('/c_new/home')->assertRedirect('/login_control');
        $this->get('/c_dpr/dpr')->assertRedirect('/login_control');
        $this->get('/c_report/losstime')->assertRedirect('/login_control');
        $this->get('/c_machine/index')->assertRedirect('/login_control');
        $this->get('/login_op/input')->assertRedirect('/login_op');
        $this->get('/login_op/input_dpr_pwa')->assertRedirect('/login_op');
        $this->postJson('/api/Sync/submit', ['id_production' => 'X'])->assertStatus(401);
    }

    public function test_legacy_index_php_prefix_is_stripped_transparently(): void
    {
        $admin = $this->createAdminUser();
        $this->actingAs($admin, 'admin');

        $this->get('/index.php/c_new/home')->assertOk();
        $this->get('/index.php/c_dpr/dpr')->assertOk();
        $this->get('/index.php/c_export/index')->assertOk();
    }

    public function test_dropped_dead_ci3_routes_return_404(): void
    {
        $admin = $this->createAdminUser();
        $this->actingAs($admin, 'admin');

        $this->get('/c_label')->assertNotFound();
        $this->get('/c_report_global')->assertNotFound();
        $this->get('/c_operator/tes')->assertNotFound();
        $this->get('/c_report/debug_cutting_tool_data')->assertNotFound();
        $this->post('/login_op/save_dpr')->assertNotFound();
        $this->post('/c_new/getDataDetail/user/user_name')->assertNotFound();
    }

    public function test_credentials_never_leak_into_master_or_operator_inertia_props(): void
    {
        $admin = $this->createAdminUser(['password' => 'SUPER_SECRET_ADMIN_PW']);
        $op = $this->createOperatorUser([
            'nik' => 'OP-LEAK-1',
            'nama_operator' => 'Kanit Leak Check',
            'jabatan' => 'kanit',
            'password_op' => 'SUPER_SECRET_OP_PW',
        ]);

        $this->actingAs($admin, 'admin');

        foreach ([
            '/c_new/master_op',
            '/c_new/master_opAct/t_operator/id_operator/'.$op->id_operator,
            '/c_new/master_user',
            '/c_new/master_userAct/user/id/'.$admin->id,
            '/c_dpr/add_dpr',
            '/c_machine/index',
        ] as $url) {
            $body = $this->get($url)->assertOk()->getContent() ?: '';
            $this->assertStringNotContainsString('SUPER_SECRET_ADMIN_PW', $body, "Leaked admin password on {$url}");
            $this->assertStringNotContainsString('SUPER_SECRET_OP_PW', $body, "Leaked operator password on {$url}");
        }

        $this->actingAs($op, 'operator');
        $opBody = $this->get('/login_op/input_dpr')->assertOk()->getContent() ?: '';
        $this->assertStringNotContainsString('SUPER_SECRET_OP_PW', $opBody);
    }

    public function test_role_middleware_enforces_posisi_on_allowlisted_mutations_and_turunan_act_redirect(): void
    {
        $mixer = $this->createAdminUser(['user_name' => 'mixer_user', 'posisi' => 'mixer']);
        $ppic = $this->createAdminUser(['user_name' => 'ppic_user', 'posisi' => 'ppic']);

        // Mixer cannot hit admin-only master delete or PPIC production plan add
        $this->actingAs($mixer, 'admin');
        $this->delete('/c_new/Delete/master_product/t_product/id_product/999')->assertForbidden();
        $this->post('/c_production_plan/Add/prod_plan_harian/production_plan', ['simpan' => '1'])->assertForbidden();
        // Mixer CAN add material_transaction
        $this->post('/c_material_transaction/Add/material_transaction/material_transaction', [
            'simpan' => '1',
            'user' => [['tanggal' => '2026-10-29', 'no_mesin' => 1, 'kode_produk' => 'M-ROLE', 'material' => 'PP']],
        ])->assertRedirect('/c_material_transaction/material_transaction');

        // PPIC cannot add material_transaction, CAN hit turunan parameterized redirect + production_plan add
        $this->actingAs($ppic, 'admin');
        $this->post('/c_material_transaction/Add/material_transaction/material_transaction', ['simpan' => '1'])->assertForbidden();
        $this->get('/c_new/master_turunan_materialAct/master_supply/id/42')
            ->assertRedirect(url('/c_new/master_supplyAct/master_supply/id/42'));

        // OT report metric works without falling back silently
        $this->get('/c_dpr/report/ot_mp/Overtime')->assertOk();
    }
}
