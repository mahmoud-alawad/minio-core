<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Minio\Models\Role;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

/**
 * Regression tests for the admin panel shell and its translations.
 */
class AdminUiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();

        $user->roles()->attach(Role::create([
            'name' => ['en' => 'Super Admin'],
            'slug' => 'super-admin',
            'is_system' => true,
        ]));

        return $user;
    }

    public function test_shell_renders_a_mount_point_and_a_noscript_fallback(): void
    {
        $this->withoutVite();

        $html = $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('id="minio-admin-root"', $html);
        $this->assertStringContainsString('<noscript>'.__('admin.javascript_required').'</noscript>', $html);

        // No inline event handlers (CSP friendly).
        $this->assertDoesNotMatchRegularExpression('/\son(change|click)=/', $html);
    }

    public function test_new_translation_keys_exist_in_every_admin_language(): void
    {
        $keys = [
            'admin.toggle_menu',
            'admin.breadcrumb',
            'admin.create_page',
            'admin.create_page_description',
            'admin.search_open',
            'admin.search_placeholder',
            'admin.search_empty',
            'admin.actions.saving',
            'admin.table.pagination',
            'admin.table.select_row',
            'admin.javascript_required',
        ];

        foreach (['en', 'it', 'ar'] as $locale) {
            foreach ($keys as $key) {
                $this->assertTrue(
                    Lang::has($key, $locale, false),
                    "Missing [{$key}] for locale [{$locale}]",
                );
            }
        }
    }

    public function test_multibyte_user_names_survive_the_bootstrap_json(): void
    {
        $this->withoutVite();

        $user = $this->admin();
        $user->forceFill(['name' => 'أحمد'])->save();

        $html = $this->actingAs($user)->get(route('admin.dashboard'))->getContent();

        $this->assertTrue(mb_check_encoding($html, 'UTF-8'));
        $this->assertStringContainsString('أحمد', $html);
    }
}
