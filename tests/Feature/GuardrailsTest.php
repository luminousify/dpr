<?php

namespace Tests\Feature;

use App\Http\Middleware\StripIndexPhpPrefix;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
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

    public function test_subpath_index_php_prefix_is_stripped_without_losing_subpath(): void
    {
        $middleware = new StripIndexPhpPrefix;
        $request = Request::create(
            '/dpr_staging/index.php/c_new/home?tab=1',
            'GET',
            [],
            [],
            [],
            ['REQUEST_URI' => '/dpr_staging/index.php/c_new/home?tab=1'],
        );

        $seenUri = '';
        $middleware->handle($request, static function (Request $next) use (&$seenUri): Response {
            $seenUri = (string) $next->server->get('REQUEST_URI', '');

            return new Response('ok');
        });

        $this->assertSame('/dpr_staging/c_new/home?tab=1', $seenUri);
    }

    public function test_static_config_and_source_invariants_hold(): void
    {
        // ADR-0001: empty migrations dir, non-database drivers, stringified PDO fetches
        $migrationFiles = glob(database_path('migrations/*.php')) ?: [];
        $this->assertSame([], $migrationFiles, 'database/migrations/ must remain empty.');

        $this->assertNotSame('database', config('session.driver'));
        $this->assertNotSame('database', config('cache.default'));
        $this->assertNotSame('database', config('queue.default'));

        $mysqlOptions = config('database.connections.mysql.options');
        $this->assertIsArray($mysqlOptions);
        $this->assertTrue($mysqlOptions[PDO::ATTR_STRINGIFY_FETCHES] ?? false);

        // Subpath-safe routing: never use bare Route::redirect() in routes/web.php
        $routesSource = (string) file_get_contents(base_path('routes/web.php'));
        $this->assertStringNotContainsString('Route::redirect(', $routesSource);

        // Scan app/, config/, routes/ for banned schema prefixes, FLUSH TABLES, raw curl_*, and LAN/prod IPs
        $bannedIps = array_map(
            static fn (string $octet): string => implode('.', ['192', '168', '1', $octet]),
            ['202', '201', '200', '252', '56', '40', '57'],
        );
        foreach (['app', 'config', 'routes'] as $dir) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($dir)));
            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }
                $contents = (string) file_get_contents($file->getPathname());
                $path = $file->getPathname();

                $this->assertStringNotContainsString('dpr_injection_new.', $contents, "Hardcoded schema prefix in {$path}");
                $this->assertStringNotContainsStringIgnoringCase('FLUSH TABLES', $contents, "FLUSH TABLES in {$path}");
                $this->assertDoesNotMatchRegularExpression('/\bcurl_(init|exec)\s*\(/', $contents, "Raw curl_* in {$path}");
                foreach ($bannedIps as $ip) {
                    $this->assertStringNotContainsString($ip, $contents, "Banned IP {$ip} in {$path}");
                }
            }
        }
    }
}
