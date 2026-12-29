<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase drops every table. Refuse to run against anything that
     * isn't clearly a test database, whatever the environment says.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']['database.default'];
        $database = (string) $app['config']["database.connections.{$connection}.database"];
        if ($database !== ':memory:' && ! preg_match('/test/i', basename($database))) {
            throw new RuntimeException("Tests must not run on the \"{$database}\" database.");
        }

        $this->reuseSchema();

        return $app;
    }

    /**
     * With TEST_REUSE_SCHEMA=1, skip rebuilding the tables: each test runs in
     * a transaction, so they are still clean. For quick repeat runs only; run
     * once without it after changing a migration. Not beforeRefreshingDatabase():
     * the empty one of the RefreshDatabase trait would win in the test classes.
     */
    private function reuseSchema(): void
    {
        if (! RefreshDatabaseState::$migrated && getenv('TEST_REUSE_SCHEMA') && Schema::hasTable('migrations')
            && DB::table('migrations')->count() === count(glob(database_path('migrations/*.php'))) && DB::table('tenants')->doesntExist()) {
            RefreshDatabaseState::$migrated = true;
        }
    }
}
