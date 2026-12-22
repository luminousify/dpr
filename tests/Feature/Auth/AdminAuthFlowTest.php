<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class AdminAuthFlowTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_admin_login_page_renders_for_guests(): void
    {
        $this->get('/login_control')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/admin-login'));
    }

    public function test_unauthenticated_get_data_detail_returns_only_divisi_never_password(): void
    {
        $user = $this->createAdminUser([
            'user_name' => 'lookup_admin',
            'password' => 'topsecret999',
            'divisi' => 'Injection',
        ]);

        $response = $this->post('/login_control/getDataDetail/user/user_name', [
            'id' => $user->user_name,
        ]);

        $response->assertOk()
            ->assertExactJson(['divisi' => 'Injection']);

        $this->assertStringNotContainsString('topsecret999', $response->getContent() ?: '');
    }

    public function test_unauthenticated_get_data_detail_rejects_disallowed_table(): void
    {
        $this->post('/login_control/getDataDetail/t_operator/nik', ['id' => 'OP1'])
            ->assertForbidden();
    }

    public function test_admin_can_login_access_dashboard_and_logout(): void
    {
        $user = $this->createAdminUser([
            'user_name' => 'admin_flow',
            'password' => 'pass123',
            'divisi' => 'Injection',
            'posisi' => 'admin',
        ]);

        $this->post('/login_control', [
            'user' => $user->user_name,
            'pass' => 'pass123',
            'divisi' => 'Injection',
        ])->assertRedirect('/c_new/home');

        $this->assertAuthenticatedAs($user, 'admin');

        $this->get('/c_new/home')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard/index')
                ->where('auth.admin.user_name', 'admin_flow')
                ->where('auth.admin.posisi', 'admin'));

        $this->post('/login_control/logout')
            ->assertRedirect('/login_control');

        $this->assertGuest('admin');
    }

    public function test_admin_login_locks_out_after_five_failed_attempts(): void
    {
        $user = $this->createAdminUser([
            'user_name' => 'lockout_admin',
            'password' => 'correctpass',
            'divisi' => 'Injection',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login_control', [
                'user' => $user->user_name,
                'pass' => 'wrongpass',
                'divisi' => 'Injection',
            ])->assertRedirect('/login_control');
        }

        // 6th attempt even with right password is blocked by rate limiter
        $this->post('/login_control', [
            'user' => $user->user_name,
            'pass' => 'correctpass',
            'divisi' => 'Injection',
        ])->assertRedirect('/login_control')
            ->assertSessionHas('error');

        $this->assertGuest('admin');
    }
}
