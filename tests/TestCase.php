<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $driver = $app['config']->get('database.default');
        $database = $app['config']->get('database.connections.'.$driver.'.database');
        // Run before RefreshDatabase can touch any schema, even with cached config.
        if (!$app->environment('testing') || !(
            ($driver === 'sqlite' && $database === ':memory:') ||
            ($driver === 'mysql' && preg_match('/\A[a-zA-Z0-9_]+_(test|testing)\z/', $database ?: ''))
        )) {
            throw new \RuntimeException('Tests require SQLite :memory: or an isolated MySQL *_test database; refusing to migrate this connection.');
        }
        if (($expected = getenv('EXPECTED_TEST_DRIVER')) && $driver !== $expected) {
            throw new \RuntimeException('Wrong test engine: expected '.$expected.', got '.$driver);
        }
        return $app;
    }
}
