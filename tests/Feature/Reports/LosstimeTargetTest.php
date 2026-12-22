<?php

namespace Tests\Feature\Reports;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class LosstimeTargetTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_losstime_target_crud_auto_copy_copy_next_and_status(): void
    {
        $admin = $this->createAdminUser(['user_name' => 'target_admin']);
        $this->actingAs($admin, 'admin');

        // Create target for 2026-11
        $createRes = $this->postJson('/c_report/target_create', [
            'tahun' => 2026,
            'bulan' => 11,
            'bagian' => 'Maintenance',
            'target_percent' => 3.5,
        ])->assertOk()->assertJson(['success' => true]);

        $id = $createRes->json('data.id');
        $this->assertIsNumeric($id);
        $id = (int) $id;

        // Duplicate same period+bagian fails gracefully
        $this->postJson('/c_report/target_create', [
            'tahun' => 2026,
            'bulan' => 11,
            'bagian' => 'Maintenance',
            'target_percent' => 4.0,
        ])->assertOk()->assertJson(['success' => false]);

        // Update target
        $this->postJson('/c_report/target_update/'.$id, [
            'target_percent' => 2.75,
        ])->assertOk()->assertJson([
            'success' => true,
            'data' => ['target_percent' => '2.75'],
        ]);

        // Month status for 2026-12 should report can_copy=true
        $this->postJson('/c_report/target_month_status', [
            'tahun' => 2026,
            'bulan' => 12,
        ])->assertOk()->assertJson([
            'success' => true,
            'status' => [
                'has_targets' => false,
                'has_previous_targets' => true,
                'can_copy' => true,
                'status' => 'can_copy',
            ],
        ]);

        // Auto-copy from 2026-11 to 2026-12
        $this->postJson('/c_report/target_auto_copy', [
            'tahun' => 2026,
            'bulan' => 12,
        ])->assertOk()->assertJson([
            'success' => true,
            'copied_count' => 1,
        ]);

        $this->assertDatabaseHas('t_losstime_target', [
            'tahun' => 2026,
            'bulan' => 12,
            'bagian' => 'Maintenance',
        ]);

        // Copy next 2 months from 2026-12 -> rolls over to 2027-01 and 2027-02
        $this->postJson('/c_report/target_copy_next', [
            'tahun' => 2026,
            'bulan' => 12,
            'months_count' => 2,
        ])->assertOk()->assertJson([
            'success' => true,
            'copied_count' => 2,
        ]);

        $this->assertDatabaseHas('t_losstime_target', ['tahun' => 2027, 'bulan' => 1, 'bagian' => 'Maintenance']);
        $this->assertDatabaseHas('t_losstime_target', ['tahun' => 2027, 'bulan' => 2, 'bagian' => 'Maintenance']);

        // Delete original
        $this->postJson('/c_report/target_delete/'.$id)
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('t_losstime_target', ['id' => $id]);
    }
}
