<?php

namespace Minio\Tests;

use Illuminate\Contracts\Config\Repository;
use Minio\MinioServiceProvider;
use Minio\Tests\Fixtures\User;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * The default Laravel users, cache and jobs tables are migrated through
 * WithMigration; the package migrations are loaded by the service provider.
 */
#[WithMigration]
abstract class TestCase extends Orchestra
{
    /**
     * The admin shell and the public layout load Vite assets that are not
     * built while testing.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [MinioServiceProvider::class];
    }

    /**
     * The CMS reads the user model from the auth config while registering,
     * so it is set here, before the package provider is loaded. The package
     * has no public site templates, so the tests render the site with the
     * minimal "testing" theme of tests/Fixtures/themes.
     */
    protected function defineEnvironment($app): void
    {
        tap($app['config'], function (Repository $config) {
            $config->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
            $config->set('auth.providers.users.model', User::class);
            $config->set('database.default', 'testing');
            $config->set('cms.themes.path', __DIR__.'/Fixtures/themes');
            $config->set('cms.themes.active', 'testing');
        });
    }
}
