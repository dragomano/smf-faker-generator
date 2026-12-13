<?php

namespace Tests;

use Bugo\PexelsLaravel\Services\PexelsService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Fakes\PexelsServiceFake;

abstract class TestCase extends BaseTestCase
{
    /**
     * The environment the suite relies on. Variables exported in the shell take precedence over phpunit.xml,
     * so they are enforced here too: tests must never reach a real database.
     */
    private const ENV = [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => ':memory:',
        'DB_FOREIGN_KEYS' => 'true',
        'DATABASE_URL' => '',
    ];

    protected PexelsServiceFake $pexels;

    public function createApplication()
    {
        // Laravel reads environment variables from $_SERVER first, then $_ENV and getenv().
        foreach (self::ENV as $name => $value) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }

        return parent::createApplication();
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Faker, mt_rand() and array_rand() share a single generator; a fixed seed makes failures reproducible.
        mt_srand(20261213);

        // Seeders and factories fetch random images from Pexels; tests must not hit the real API.
        $this->app->instance(PexelsService::class, $this->pexels = new PexelsServiceFake);
    }
}
