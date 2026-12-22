<?php

namespace Tests\Feature\Operations;

use App\Services\Scheduler\WebSocketTransportInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SchedulerTmsBridgeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_scheduler_routes_reject_non_loopback_ips(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.55'])
            ->get('/c_scheduler/ping')
            ->assertForbidden();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.55'])
            ->get('/c_scheduler/send_notif_controller_edit/1')
            ->assertForbidden();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.55'])
            ->get('/c_scheduler/ping_ori')
            ->assertForbidden();
    }

    public function test_scheduler_ping_uses_configured_tms_base_url_and_ws_transport_without_real_network(): void
    {
        $mcId = DB::table('machine_use')->insertGetId([
            'tanggal' => '2026-10-28',
            'no_mesin' => 5,
            'running' => 1,
            'send' => '0',
        ]);
        DB::table('t_no_mesin_copy')->insert([
            'no_mesin' => 5,
            'ip' => '127.0.0.1:9999',
        ]);

        Http::fake([
            'http://tms.invalid/Machine/get/MC05' => Http::response('{"mc":"MC05","status":"RUN"}', 200),
        ]);

        $sent = [];
        $fakeWs = new class($sent) implements WebSocketTransportInterface
        {
            /** @var list<array{url: string, message: string}> */
            public array $sent;

            /** @param  list<array{url: string, message: string}>  $initial */
            public function __construct(array $initial)
            {
                $this->sent = $initial;
            }

            public function sendAndReceive(string $serverUrl, string $message): string
            {
                $this->sent[] = ['url' => $serverUrl, 'message' => $message];

                return 'ACK:MC05';
            }
        };

        $this->app->instance(WebSocketTransportInterface::class, $fakeWs);

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->get('/c_scheduler/ping')
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'sent' => 1,
            ]);

        $this->assertCount(1, $fakeWs->sent);
        $this->assertSame('ws://127.0.0.1:9999', $fakeWs->sent[0]['url']);
        $this->assertStringContainsString('MC05', $fakeWs->sent[0]['message']);
        $this->assertDatabaseHas('machine_use', [
            'id_machine_use' => $mcId,
            'send' => '1',
        ]);
    }
}
