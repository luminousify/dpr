<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertIsolatedLocalTestDatabase();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    /**
     * Hard zero-production-data lock: abort immediately unless running
     * strictly against loopback MySQL/MariaDB with a *_l13_test database
     * (or in-memory SQLite).
     */
    protected function assertIsolatedLocalTestDatabase(): void
    {
        $defaultConnection = (string) config('database.default', '');
        $driver = (string) config("database.connections.{$defaultConnection}.driver", '');
        $host = (string) config("database.connections.{$defaultConnection}.host", '');
        $database = (string) config("database.connections.{$defaultConnection}.database", '');

        $isAllowedDriverHost = $driver === 'sqlite'
            || in_array($host, ['127.0.0.1', 'localhost'], true);

        $isAllowedDatabase = $database === ':memory:'
            || str_ends_with($database, '_l13_test');

        if (! $isAllowedDriverHost || ! $isAllowedDatabase) {
            throw new RuntimeException(sprintf(
                'Refusing to run tests against non-isolated database [driver=%s, host=%s, database=%s].',
                $driver,
                $host,
                $database,
            ));
        }

        if ($driver !== 'sqlite') {
            $activeDb = DB::connection()->getDatabaseName();
            if (! is_string($activeDb) || ! str_ends_with($activeDb, '_l13_test')) {
                throw new RuntimeException(sprintf(
                    'Refusing to run tests: active database [%s] does not end with _l13_test.',
                    (string) $activeDb,
                ));
            }
        }
    }
}
