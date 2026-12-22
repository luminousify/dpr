<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class OperatorAuthFlowTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_operator_login_page_renders_and_divisi_lookup_strips_password(): void
    {
        $op = $this->createOperatorUser([
            'nik' => 'OP9988',
            'password_op' => 'supersecret_op',
            'divisi' => 'INJECTION',
        ]);

        $this->get('/login_op')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/operator-login'));

        $res = $this->post('/index.php/c_operator/getDataDetail/t_operator/nik', [
            'id' => $op->nik,
        ]);

        $res->assertOk()->assertExactJson(['divisi' => 'INJECTION']);
        $this->assertStringNotContainsString('supersecret_op', $res->getContent() ?: '');
    }

    public function test_inactive_operator_cannot_login(): void
    {
        $op = $this->createOperatorUser([
            'nik' => 'OP_INACT',
            'password_op' => 'pass123',
            'divisi' => 'INJECTION',
            'status' => 0,
        ]);

        $this->post('/login_op/ceklogin', [
            'nik' => $op->nik,
            'password' => 'pass123',
            'divisi' => 'INJECTION',
        ])->assertRedirect('/login_op')
            ->assertSessionHas('gagal');

        $this->assertGuest('operator');
    }

    public function test_active_operator_can_login_change_password_and_logout(): void
    {
        $op = $this->createOperatorUser([
            'nik' => 'OP_ACTIVE',
            'password_op' => 'oldpass',
            'divisi' => 'INJECTION',
            'status' => 1,
        ]);

        $this->post('/login_op/ceklogin', [
            'nik' => $op->nik,
            'password' => 'oldpass',
            'divisi' => 'INJECTION',
        ])->assertRedirect('/login_op/input');

        $this->assertAuthenticatedAs($op, 'operator');

        // Wrong old password
        $this->post('/login_op/change_passwordAct/'.$op->id_operator, [
            'password_old' => 'wrong',
            'newPass' => 'newpass1',
            'confirmPass' => 'newpass1',
        ])->assertRedirect('/login_op/change_password')
            ->assertSessionHas('salah');

        // Valid change
        $this->post('/login_op/change_passwordAct/'.$op->id_operator, [
            'password_old' => 'oldpass',
            'newPass' => 'newpass1',
            'confirmPass' => 'newpass1',
        ])->assertRedirect('/login_op/change_password')
            ->assertSessionHas('success_change_password');

        $updated = DB::table('t_operator')->where('id_operator', $op->id_operator)->value('password_op');
        $this->assertSame('newpass1', $updated);

        $this->post('/login_op/logout')->assertRedirect('/login_op');
        $this->assertGuest('operator');
    }
}
