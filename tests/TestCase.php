<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Refuse to run against a real database. With a cached config (the Docker
     * dev containers cache it in storage/framework/cache/config.php) Laravel
     * ignores phpunit.xml, so RefreshDatabase would wipe the live database.
     * Checked here, before the test traits (RefreshDatabase) run.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($app->configurationIsCached() || $database !== ':memory:') {
            fwrite(STDERR, "\nREFUSING TO RUN TESTS: they would use the real database ({$connection}: {$database}).\n"
                .'Config is cached'.($app->configurationIsCached() ? ' at '.$app->getCachedConfigPath() : ' (no)')
                .". Run `php artisan config:clear` first.\n");
            exit(1);
        }

        return $app;
    }
}
