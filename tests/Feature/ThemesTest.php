<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Minio\Facades\Cms;
use Minio\Facades\Theme;
use Minio\Tests\TestCase;
use Minio\Themes\ThemeManager;

class ThemesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Theme::deactivate();
        Cms::flush();

        parent::tearDown();
    }

    public function test_themes_are_discovered_from_their_manifest(): void
    {
        $themes = Theme::all();

        $this->assertSame(['alpha', 'beta', 'testing'], array_keys($themes));
        $this->assertSame('Alpha', $themes['alpha']->title());
        $this->assertSame('1.0.0', $themes['alpha']->version());
        $this->assertSame('Beta', $themes['beta']->title());
        $this->assertSame('alpha', $themes['beta']->parent());
    }

    public function test_the_configured_theme_is_active_after_booting(): void
    {
        $this->assertSame('testing', Theme::active()->name);
    }

    public function test_the_package_ships_no_site_views(): void
    {
        Theme::deactivate();

        $this->assertFalse(view()->exists('site.layout'));
        $this->assertFalse(view()->exists('site.home'));
        $this->assertFalse(view()->exists('site.show'));
        $this->assertFalse(view()->exists('site.forms.show'));
    }

    public function test_the_active_theme_overrides_the_site_templates(): void
    {
        Theme::activate('alpha');

        $this->get('/')->assertOk()->assertSee('ALPHA-HOME pages=0');
        $this->assertSame('alpha', Theme::active()->name);
    }

    public function test_templates_missing_from_a_theme_fall_back_to_its_parent(): void
    {
        Theme::activate('alpha');

        $this->assertStringContainsString('themes/testing', view()->getFinder()->find('site.layout'));
        $this->assertStringContainsString('themes/alpha', view()->getFinder()->find('blocks.hero'));
    }

    public function test_a_child_theme_wins_over_its_parent_and_inherits_the_rest(): void
    {
        Theme::activate('beta');

        $this->get('/')->assertOk()->assertSee('BETA-HOME')->assertDontSee('ALPHA-HOME');
        $this->assertStringContainsString('themes/alpha', view()->getFinder()->find('blocks.hero'));
        $this->assertStringContainsString('themes/testing', view()->getFinder()->find('site.layout'));
    }

    public function test_deactivating_removes_the_theme_views(): void
    {
        Theme::activate('alpha');
        Theme::deactivate();

        $this->assertNull(Theme::active());
        $this->assertFalse(view()->exists('site.home'));
    }

    public function test_activating_a_theme_replaces_the_previous_one(): void
    {
        Theme::activate('alpha');
        Theme::activate('beta');

        $this->get('/')->assertSee('BETA-HOME');
        $this->assertSame('beta', Theme::active()->name);
    }

    public function test_an_unknown_theme_cannot_be_activated(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Theme::activate('missing');
    }

    public function test_the_configured_theme_is_activated_on_boot(): void
    {
        Theme::deactivate();
        config(['cms.themes.active' => 'alpha']);

        app(ThemeManager::class)->boot();

        $this->get('/')->assertSee('ALPHA-HOME');
    }

    public function test_a_missing_configured_theme_activates_nothing(): void
    {
        Theme::deactivate();
        config(['cms.themes.active' => 'missing']);

        app(ThemeManager::class)->boot();

        $this->assertNull(Theme::active());
    }

    public function test_the_theme_active_filter_chooses_the_theme(): void
    {
        Theme::deactivate();
        Cms::filter('theme.active', fn () => 'beta');

        app(ThemeManager::class)->boot();

        $this->assertSame('beta', Theme::active()->name);
    }

    public function test_vite_entries_come_from_the_theme_or_the_host_config(): void
    {
        config(['cms.frontend.vite' => ['resources/css/app.css']]);

        $this->assertSame(['resources/css/app.css'], Theme::viteEntries());

        Theme::activate('alpha');

        $this->assertCount(1, Theme::viteEntries());
        $this->assertStringEndsWith('alpha/resources/css/theme.css', Theme::viteEntries()[0]);

        Theme::activate('beta');

        $this->assertSame(['resources/css/app.css'], Theme::viteEntries());
    }
}
