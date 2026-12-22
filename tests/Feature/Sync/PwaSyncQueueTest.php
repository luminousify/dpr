<?php

namespace Tests\Feature\Sync;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SeedsDprFixtures;
use Tests\TestCase;

class PwaSyncQueueTest extends TestCase
{
    use DatabaseTransactions;
    use SeedsDprFixtures;

    public function test_pwa_reference_data_and_session_ping_degrade_gracefully_for_guests(): void
    {
        $this->get('/login_op/pwa_reference_data')
            ->assertOk()
            ->assertExactJson(['kanit' => [], 'bom' => [], 'cutting_tools' => []]);

        $this->get('/login_op/pwa_session_ping')
            ->assertOk()
            ->assertExactJson(['valid' => false]);
    }

    public function test_pwa_session_ping_returns_safe_identity_without_password_op(): void
    {
        $op = $this->createOperatorUser([
            'nik' => 'OP-PING-1',
            'nama_operator' => 'Rina Op',
            'password_op' => 'must_never_leak',
            'divisi' => 'INJECTION',
        ]);
        $productId = $this->createProduct();
        $this->createBom($productId);
        $this->createCuttingTool(['code' => 'CT-PWA-1']);

        $this->actingAs($op, 'operator');

        $ping = $this->get('/login_op/pwa_session_ping')->assertOk();
        $ping->assertJson([
            'valid' => true,
            'identity' => [
                'nik' => 'OP-PING-1',
                'nama_operator' => 'Rina Op',
                'divisi' => 'INJECTION',
            ],
        ]);
        $this->assertStringNotContainsString('must_never_leak', $ping->getContent() ?: '');

        $this->get('/login_op/pwa_reference_data')
            ->assertOk()
            ->assertJsonStructure(['kanit', 'bom', 'cutting_tools']);
    }

    public function test_sync_submit_enqueues_idempotently_and_enforces_auth_and_validation(): void
    {
        // Unauthenticated -> 401
        $this->postJson('/api/Sync/submit', ['id_production' => 'P1'])
            ->assertStatus(401)
            ->assertJson(['status' => 'error']);

        $op = $this->createOperatorUser();
        $this->actingAs($op, 'operator');

        // Empty body -> 400
        $this->call('POST', '/api/Sync/submit', [], [], [], ['CONTENT_TYPE' => 'application/json'], '')
            ->assertStatus(400);

        // Missing id_production -> 422
        $this->postJson('/api/Sync/submit', ['user' => []])
            ->assertStatus(422);

        // Valid enqueue -> 200 queued
        $this->postJson('/api/Sync/submit', [
            'id_production' => '  PWA-ID-001  ',
            'user' => ['0' => ['operator' => 'Budi', 'qty_ok' => '100']],
        ])->assertOk()->assertExactJson([
            'status' => 'queued',
            'id_production' => 'PWA-ID-001',
        ]);

        // Idempotent retry -> still 200 queued, still 1 row
        $this->postJson('/api/Sync/submit', [
            'id_production' => 'PWA-ID-001',
            'user' => ['0' => ['operator' => 'Budi', 'qty_ok' => '100']],
        ])->assertOk()->assertExactJson([
            'status' => 'queued',
            'id_production' => 'PWA-ID-001',
        ]);

        $this->assertSame(1, DB::table('t_sync_queue')->where('id_production', 'PWA-ID-001')->count());
    }

    public function test_queue_drain_enforces_loopback_drains_normal_and_flags_duplicates_for_supervisor_review(): void
    {
        // Non-loopback IP -> 403
        $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])
            ->get('/c_sync/queue_drain')
            ->assertForbidden();

        $admin = $this->createAdminUser();
        $op = $this->createOperatorUser();
        $productId = $this->createProduct();
        $bomId = $this->createBom($productId);
        $toolId = $this->createCuttingTool();

        // Enqueue 1st valid record and 2nd duplicate (same tanggal+mesin+shift+id_bom)
        $this->actingAs($op, 'operator');
        $baseUser = [
            'tanggal' => '2026-10-18',
            'shift' => '2',
            'mesin' => '3',
            'id_bom' => (string) $bomId,
            'operator' => 'Budi Op',
            'kanit' => 'Marjoko',
            'group' => 'B',
            'nwt_mp' => '8',
            'ot_mp' => '0',
            'qty_ok' => '500',
            'qty_ng' => '5',
            'qty_lt' => '0.5',
            'qty_lt_minutes' => '30',
            'nett_prod' => '30',
            'gross_prod' => '32',
            'production_time' => '6.5',
            'customer' => 'PT. Indonesia Epson Industry',
        ];

        $this->postJson('/api/Sync/submit', [
            'id_production' => 'DRAIN-OK-01',
            'user' => ['0' => $baseUser],
            'detail' => ['0' => ['nama' => 'SCRATCH', 'kategori' => 'Appearance', 'qty' => '5', 'satuan' => 'Pcs', 'type' => 'NG']],
            'ress' => ['0' => ['id_product' => (string) $productId, 'id_bom' => (string) $bomId, 'qty' => '500']],
            'cutting_tools_ids' => [(string) $toolId],
            'runner' => '1.5',
        ])->assertOk();

        $this->postJson('/api/Sync/submit', [
            'id_production' => 'DRAIN-DUP-02',
            'user' => ['0' => $baseUser],
            'runner' => '1.5',
        ])->assertOk();

        // Loopback drain
        $drainRes = $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/c_sync/queue_drain')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'processed' => 2,
                'summary' => [
                    'claimed' => 2,
                    'done' => 1,
                    'duplicate' => 1,
                    'error' => 0,
                ],
            ]);
        $this->assertNotEmpty($drainRes->json());

        $this->assertDatabaseHas('t_production_op', ['id_production' => 'DRAIN-OK-01']);
        $this->assertDatabaseMissing('t_production_op', ['id_production' => 'DRAIN-DUP-02']);
        $this->assertDatabaseHas('t_sync_queue', ['id_production' => 'DRAIN-DUP-02', 'status' => 'duplicate_review']);

        // Supervisor review page + approve flow
        $this->actingAs($admin, 'admin');
        $this->get('/c_sync/duplicate_review')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('sync/duplicate-review')
                ->has('rows'));

        $dupRow = DB::table('t_sync_queue')->where('id_production', 'DRAIN-DUP-02')->first();
        $this->assertNotNull($dupRow);

        $this->post('/c_sync/approve_duplicate/'.$dupRow->id)
            ->assertRedirect('/c_sync/duplicate_review')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('t_production_op', ['id_production' => 'DRAIN-DUP-02']);
        $this->assertDatabaseHas('t_sync_queue', ['id' => $dupRow->id, 'status' => 'done']);

        // Also verify reject deletes queue row
        $rejId = DB::table('t_sync_queue')->insertGetId([
            'id_production' => 'DRAIN-REJ-03',
            'payload' => (string) json_encode(['id_production' => 'DRAIN-REJ-03', 'user' => ['0' => $baseUser]]),
            'status' => 'duplicate_review',
        ]);

        $this->post('/c_sync/reject_duplicate/'.$rejId)
            ->assertRedirect('/c_sync/duplicate_review');
        $this->assertDatabaseMissing('t_sync_queue', ['id' => $rejId]);
    }

    public function test_artisan_dpr_sync_drain_command_drains_pending_rows(): void
    {
        $productId = $this->createProduct();
        $bomId = $this->createBom($productId);

        DB::table('t_sync_queue')->insert([
            'id_production' => 'ARTISAN-DRAIN-01',
            'payload' => (string) json_encode([
                'id_production' => 'ARTISAN-DRAIN-01',
                'user' => ['0' => [
                    'tanggal' => '2026-10-19',
                    'shift' => '1',
                    'mesin' => '5',
                    'id_bom' => (string) $bomId,
                    'operator' => 'Artisan Op',
                    'qty_ok' => '250',
                ]],
            ]),
            'status' => 'pending',
        ]);

        $this->artisan('dpr:sync-drain --limit=10')
            ->assertExitCode(0);

        $this->assertDatabaseHas('t_production_op', ['id_production' => 'ARTISAN-DRAIN-01']);
        $this->assertDatabaseHas('t_sync_queue', ['id_production' => 'ARTISAN-DRAIN-01', 'status' => 'done']);
    }
}
