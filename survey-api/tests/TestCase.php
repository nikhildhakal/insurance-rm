<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $environment = (string) config('app.env');
        $database = (string) config('database.connections.mysql.database');

        // The in-app System Testing run (SYSTEM_TESTING_ENABLED=1) deliberately uses the local app database.
        $inAppRun = getenv('SYSTEM_TESTING_ENABLED') === '1';

        if ($environment !== 'testing' || (!$inAppRun && !preg_match('/(^|[-_])test(ing)?($|[-_])/i', $database))) {
            throw new \RuntimeException(
                "Tests blocked: APP_ENV must be testing and the MySQL database must be test-only; "
                . "active environment={$environment}, database={$database}."
            );
        }
    }
}
