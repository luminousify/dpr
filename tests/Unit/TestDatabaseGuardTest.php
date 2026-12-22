<?php

namespace Tests\Unit;

use RuntimeException;
use Tests\TestCase;

class TestDatabaseGuardTest extends TestCase
{
    public function test_isolated_local_test_database_passes_guard(): void
    {
        $this->assertSame('127.0.0.1', config('database.connections.mysql.host'));
        $this->assertSame('dpr_l13_test', config('database.connections.mysql.database'));
        $this->assertSame('http://tms.invalid', config('dpr.tms_base_url'));
    }

    public function test_guard_rejects_non_loopback_host(): void
    {
        config(['database.connections.mysql.host' => '10.0.0.5']);

        $this->expectException(RuntimeException::class);
        $this->assertIsolatedLocalTestDatabase();
    }

    public function test_guard_rejects_database_without_l13_test_suffix(): void
    {
        config(['database.connections.mysql.database' => 'dpr_injection_new']);

        $this->expectException(RuntimeException::class);
        $this->assertIsolatedLocalTestDatabase();
    }
}
