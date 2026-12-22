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
}
