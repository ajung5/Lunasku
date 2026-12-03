<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** Refuse to run RefreshDatabase until the application is safely isolated. */
    public function createApplication()
    {
        $app = parent::createApplication();
        $config = $app['config'];

        $checks = [
            'runningInConsole' => (bool) $app->runningInConsole(),
            'runningUnitTests' => $app->runningUnitTests(),
            'app.env (testing)' => $config->get('app.env') === 'testing',
            'database.default (sqlite)' => $config->get('database.default') === 'sqlite',
            'sqlite.driver' => $config->get('database.connections.sqlite.driver') === 'sqlite',
            'sqlite.database (:memory:)' => $config->get('database.connections.sqlite.database') === ':memory:',
            'sqlite.url (empty)' => in_array($config->get('database.connections.sqlite.url'), [null, ''], true),
            'session.driver (array)' => $config->get('session.driver') === 'array',
            'cache.default (array)' => $config->get('cache.default') === 'array',
            'mail.default (array)' => $config->get('mail.default') === 'array',
            'queue.default (sync)' => $config->get('queue.default') === 'sync',
            'config cache (absent)' => !$app->configurationIsCached(),
            'route cache (absent)' => !$app->routesAreCached(),
        ];

        $failed = array_keys(array_filter($checks, static fn ($ok) => !$ok));
        if ($failed !== []) {
            // Parameter names only; never expose credentials or actual database URLs.
            throw new RuntimeException('Unsafe test environment: '.implode(', ', $failed)
                .'. Run vendor/bin/phpunit --configuration phpunit.xml (tests/bootstrap.php required).');
        }

        return $app;
    }
}
