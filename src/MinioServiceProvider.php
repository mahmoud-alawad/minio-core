<?php

namespace Minio;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Minio\Collections\CollectionRegistry;
use Minio\Console\InstallCommand;
use Minio\Console\MakeCollection;
use Minio\Console\PublishScheduledPages;
use Minio\Console\SyncCollections;
use Minio\Events\FormSubmitted;
use Minio\Events\PagePublished;
use Minio\Events\ResourceDeleted;
use Minio\Events\ResourceSaved;
use Minio\Hooks\HookManager;
use Minio\Http\Middleware\AdminLocale;
use Minio\Http\Middleware\AuthenticateAdmin;
use Minio\Http\Middleware\AuthenticateApiToken;
use Minio\Http\Middleware\EnsureTwoFactorVerified;
use Minio\Http\Middleware\PermissionMiddleware;
use Minio\Http\Middleware\ServeAdminSpa;
use Minio\Http\Middleware\SiteLocale;
use Minio\Http\Middleware\SiteLocaleDefault;
use Minio\Http\Middleware\TrackPageVisit;
use Minio\Listeners\DispatchWebhooks;
use Minio\Listeners\RecordActivity;
use Minio\Listeners\SendFormNotification;
use Minio\Models\Page;
use Minio\Plugins\PluginManager;
use Minio\Services\Admin\AdminDashboardService;
use Minio\Services\Admin\AdminMenu;
use Minio\Services\Admin\AnalyticsService;
use Minio\Services\Admin\CustomFieldService;
use Minio\Services\Admin\FieldConfigService;
use Minio\Services\Admin\MailSettingsService;
use Minio\Services\Admin\RelationService;
use Minio\Services\Admin\UploadService;
use Minio\Services\Admin\ValidationService;
use Minio\Services\FormSubmissionService;
use Minio\Services\LocalizationManager;
use Minio\Services\MediaStorage;
use Minio\Services\Pages\RedirectRecorder;
use Minio\Support\BlockRegistry;
use Minio\Support\Collections;
use Minio\Themes\ThemeManager;
use PDOException;

class MinioServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(RedirectRecorder::class);
        $this->mergeConfigFrom(__DIR__.'/../config/admin.php', 'admin');
        $this->mergeConfigFrom(__DIR__.'/../config/cms.php', 'cms');
        $this->mergeConfigFrom(__DIR__.'/../config/localization.php', 'localization');

        $this->app['config']->set(
            'admin.resources.users.model',
            $this->app['config']->get('auth.providers.users.model'),
        );

        /*
        |--------------------------------------------------------------------------
        | Admin feature services
        |--------------------------------------------------------------------------
        */
        $this->app->singleton(CustomFieldService::class);
        $this->app->singleton(FieldConfigService::class);
        $this->app->singleton(RelationService::class);
        $this->app->singleton(MediaStorage::class);
        $this->app->singleton(UploadService::class);
        $this->app->singleton(ValidationService::class);
        $this->app->singleton(AdminMenu::class);
        $this->app->singleton(BlockRegistry::class);
        $this->app->singleton(AdminDashboardService::class);
        $this->app->singleton(AnalyticsService::class);
        $this->app->singleton(FormSubmissionService::class);

        /*
        |--------------------------------------------------------------------------
        | Extension hooks
        |--------------------------------------------------------------------------
        |
        | A single registry shared by the whole app: filters registered from a
        | host service provider must be visible to every CMS code path that
        | applies them. Reached through the Minio\Facades\Cms facade. The
        | "enabled" flag is read on every call (not captured here) so it can
        | be flipped at runtime, e.g. in tests.
        |
        */
        $this->app->singleton(CollectionRegistry::class);
        $this->app->singleton(ThemeManager::class);
        $this->app->singleton(PluginManager::class);
        $this->app->singleton(CmsManager::class);
        $this->app->singleton(HookManager::class, fn ($app) => new HookManager(
            $app,
            fn (): bool => (bool) $app['config']->get('cms.hooks.enabled', true),
        ));

        /*
        |--------------------------------------------------------------------------
        | Localization manager
        |--------------------------------------------------------------------------
        */
        $this->app->singleton(LocalizationManager::class, fn ($app) => new LocalizationManager(
            $app['config']->get('app.locale', 'en'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerBootedCallbacks();
        $this->linkPublicAssets();
        $this->registerResources();
        $this->registerMiddlewareAliases();
        $this->registerViewData();
        $this->applyMailSettings();
        $this->registerEventListeners();
        $this->registerCommands();
        $this->registerPublishing();
    }

    /**
     * Plugins and code-registered collections are added by host and package
     * providers while they boot, so collections and routes wait until every
     * provider has booted. The theme is activated at the same point, once the
     * host has had the chance to register its "theme.active" filter.
     */
    private function registerBootedCallbacks(): void
    {
        $this->app->booted(function () {
            $this->app->make(CmsManager::class)->bootPlugins();
            $this->app->make(ThemeManager::class)->boot();
            Collections::register();
            $this->loadPackageRoutes();
        });
    }

    /**
     * The admin skin is compiled from the package's vite.config.js straight
     * into its public/build directory (manifest + hot file included).
     * Installed applications publish it with `minio:install` (or
     * `vendor:publish --tag=minio-assets`), which copies it to
     * public/vendor/minio. While developing locally, and only when nothing
     * was published, link the package's public/ directory there instead so
     * rebuilds show up immediately. The link is never created elsewhere:
     * symlinks do not survive many deploy pipelines.
     */
    private function linkPublicAssets(): void
    {
        $packagePublic = realpath(__DIR__.'/../public');

        if (! $packagePublic || ! $this->app->environment('local') || file_exists(public_path('vendor/minio'))) {
            return;
        }

        if (! is_dir(public_path('vendor'))) {
            mkdir(public_path('vendor'), 0755, true);
        }

        if (! is_link(public_path('vendor/minio'))) {
            symlink(
                $this->relativePath(public_path('vendor'), $packagePublic),
                public_path('vendor/minio'),
            );
        }
    }

    /**
     * Views are registered twice: under the `minio::` namespace, and as an
     * un-namespaced location so existing host templates keep resolving
     * `view('admin.*')` and `<x-admin.*>`. The package path is appended last,
     * so host overrides still win. Translations are likewise loaded without a
     * namespace, as a fallback for the host `lang/` files.
     */
    private function registerResources(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'minio');

        $this->app['view']->addLocation(
            realpath(__DIR__.'/../resources/views'),
        );

        $this->loadTranslationsFrom(__DIR__.'/../lang');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    private function registerMiddlewareAliases(): void
    {
        $this->app['router']->aliasMiddleware('permission', PermissionMiddleware::class);
        $this->app['router']->aliasMiddleware('admin.locale', AdminLocale::class);
        $this->app['router']->aliasMiddleware('admin.spa', ServeAdminSpa::class);
        $this->app['router']->aliasMiddleware('admin.2fa', EnsureTwoFactorVerified::class);
        $this->app['router']->aliasMiddleware('admin.auth', AuthenticateAdmin::class);
        $this->app['router']->aliasMiddleware('api.token', AuthenticateApiToken::class);
        $this->app['router']->aliasMiddleware('site.locale', SiteLocale::class);
        $this->app['router']->aliasMiddleware('site.locale.default', SiteLocaleDefault::class);
        $this->app['router']->aliasMiddleware('site.track', TrackPageVisit::class);
    }

    /**
     * Gives the public header and footer the published pages for their
     * navigation links.
     */
    private function registerViewData(): void
    {
        View::composer(
            ['site.components.header', 'site.components.footer'],
            function ($view) {
                $view->with('navPages', Page::query()
                    ->published()
                    ->orderBy('created_at')
                    ->limit(8)
                    ->get());
            }
        );
    }

    /**
     * Applies the SMTP/sender configuration saved from the admin panel to the
     * live mail config. A missing or unreachable database (fresh clone,
     * `composer install`, image builds) must not stop the application booting.
     */
    private function applyMailSettings(): void
    {
        try {
            $hasSettings = Schema::hasTable('settings');
        } catch (QueryException|PDOException) {
            return;
        }

        if ($hasSettings) {
            $this->app->make(MailSettingsService::class)->apply();
        }
    }

    private function registerEventListeners(): void
    {
        Event::listen(FormSubmitted::class, SendFormNotification::class);
        Event::listen(ResourceSaved::class, RecordActivity::class);
        Event::listen(ResourceDeleted::class, RecordActivity::class);
        Event::listen(ResourceSaved::class, DispatchWebhooks::class);
        Event::listen(ResourceDeleted::class, DispatchWebhooks::class);
        Event::listen(PagePublished::class, DispatchWebhooks::class);
    }

    private function registerCommands(): void
    {
        $this->commands([PublishScheduledPages::class, SyncCollections::class, MakeCollection::class, InstallCommand::class]);

        // Announce pages whose scheduled publication date has been reached.
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('minio:publish-scheduled')->everyMinute();
        });
    }

    private function registerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/admin.php' => $this->app->configPath('admin.php'),
            __DIR__.'/../config/cms.php' => $this->app->configPath('cms.php'),
            __DIR__.'/../config/localization.php' => $this->app->configPath('localization.php'),
        ], 'minio-config');

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath(),
        ], 'minio-lang');

        $this->publishes([
            __DIR__.'/../public' => public_path('vendor/minio'),
        ], 'minio-assets');
    }

    /**
     * Compute a filesystem-relative path from $from (a directory path) to $to.
     *
     * Used to build a symlink target that stays valid regardless of where the
     * repository is mounted (host or container).
     */
    private function relativePath(string $from, string $to): string
    {
        $from = array_values(array_filter(explode('/', realpath($from))));
        $to = array_values(array_filter(explode('/', realpath($to))));

        $i = 0;

        while (isset($from[$i], $to[$i]) && $from[$i] === $to[$i]) {
            $i++;
        }

        return str_repeat('../', count($from) - $i).implode('/', array_slice($to, $i));
    }

    /**
     * Loads the package routes once collections have been registered, since
     * the admin routes are generated from them. Package route files do not
     * inherit the `web` middleware group, so admin and site routes are wrapped
     * explicitly to keep sessions, CSRF and encrypted cookies working.
     */
    protected function loadPackageRoutes(): void
    {
        if (config('cms.api.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }

        Route::middleware('web')
            ->group(function () {
                $this->loadRoutesFrom(__DIR__.'/../routes/admin.php');

                if (config('cms.frontend.enabled', true)) {
                    $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
                }
            });
    }
}
