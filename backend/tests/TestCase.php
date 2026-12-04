<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Prepare the test environment before the application boots.
     *
     * Docker injects the DB_* variables into $_ENV, and Laravel's env()
     * helper reads $_ENV before phpunit.xml values. Forcing the in-memory
     * SQLite connection here guarantees tests never touch the development
     * MySQL database.
     */
    protected function setUp(): void
    {
        $testEnvironment = [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => ':memory:',
            'DB_URL' => '',
        ];

        foreach ($testEnvironment as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();
    }
}
