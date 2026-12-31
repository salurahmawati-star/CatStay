<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        $config = $app['config'];

        if (
            !$app->environment('testing') ||
            $config->get('database.default') !== 'sqlite' ||
            $config->get('database.connections.sqlite.database') !== ':memory:' ||
            !empty($config->get('database.connections.sqlite.url'))
        ) {
            throw new RuntimeException(
                'Pengujian dihentikan: database harus SQLite in-memory.'
            );
        }

        $connection = $app['db']->connection();

        if (
            $connection->getDriverName() !== 'sqlite' ||
            $connection->getDatabaseName() !== ':memory:'
        ) {
            throw new RuntimeException(
                'Koneksi database pengujian tidak aman.'
            );
        }

        return $app;
    }
}
