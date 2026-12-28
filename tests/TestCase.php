<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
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

        return $app;
    }
}
