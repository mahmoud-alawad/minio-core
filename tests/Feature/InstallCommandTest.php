<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Minio\Models\Permission;
use Minio\Models\Role;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;
use Minio\Traits\HasCmsRoles;

class InstallCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_roles_and_creates_the_first_administrator(): void
    {
        $this->artisan('minio:install', [
            '--no-publish' => true,
            '--name' => 'Site Owner',
            '--email' => 'owner@example.com',
            '--password' => 'a-strong-secret',
        ])->assertSuccessful();

        $this->assertTrue(Role::where('slug', 'super-admin')->exists());
        $this->assertGreaterThan(0, Permission::count());

        $owner = User::where('email', 'owner@example.com')->firstOrFail();
        $this->assertSame('Site Owner', $owner->name);
        $this->assertTrue(Hash::check('a-strong-secret', $owner->password));
        $this->assertTrue($owner->hasRole('super-admin'));
        $this->assertTrue($owner->hasPermission('anything.at.all'));
    }

    public function test_running_it_twice_does_not_duplicate_anything(): void
    {
        $options = ['--no-publish' => true, '--email' => 'owner@example.com', '--password' => 'a-strong-secret'];

        $this->artisan('minio:install', $options)->assertSuccessful();
        $roles = Role::count();
        $permissions = Permission::count();

        $this->artisan('minio:install', $options)->assertSuccessful();

        $this->assertSame($roles, Role::count());
        $this->assertSame($permissions, Permission::count());
        $this->assertSame(1, User::where('email', 'owner@example.com')->count());
    }

    public function test_it_skips_the_administrator_when_a_super_admin_already_exists(): void
    {
        $this->artisan('minio:install', ['--no-publish' => true, '--email' => 'first@example.com', '--password' => 'a-strong-secret'])
            ->assertSuccessful();

        $this->artisan('minio:install', ['--no-publish' => true, '--no-interaction' => true])
            ->expectsOutputToContain('A super admin already exists')
            ->assertSuccessful();

        $this->assertSame(1, User::count());
    }

    public function test_it_rejects_a_weak_administrator_password(): void
    {
        $this->artisan('minio:install', ['--no-publish' => true, '--email' => 'owner@example.com', '--password' => 'short'])
            ->expectsOutputToContain('needs at least 8 characters')
            ->assertSuccessful();

        $this->assertSame(0, User::count());
    }

    public function test_it_stops_when_the_user_model_lacks_the_roles_trait(): void
    {
        config(['auth.providers.users.model' => PlainInstallUser::class]);

        $this->artisan('minio:install', ['--no-publish' => true])
            ->expectsOutputToContain('does not use the HasCmsRoles trait')
            ->assertFailed();

        $this->assertSame(0, Role::count());
    }

    public function test_the_trait_makes_the_account_columns_fillable_and_cast(): void
    {
        $user = new TraitOnlyUser;

        $this->assertContains('blocked_at', $user->getFillable());
        $this->assertArrayHasKey('last_login_at', $user->getCasts());
    }

    public function test_the_users_columns_migration_is_safe_to_run_on_existing_tables(): void
    {
        $migration = require dirname(__DIR__, 2).'/database/migrations/2026_11_27_000000_add_cms_columns_to_users_table.php';

        $columns = ['phone_verified_at', 'phone', 'address', 'locale', 'timezone', 'notes'];

        Schema::table('users', fn ($table) => $table->dropColumn($columns));
        $this->assertFalse(Schema::hasColumn('users', 'notes'));

        $migration->up();
        $migration->up();

        foreach ($columns as $column) {
            $this->assertTrue(Schema::hasColumn('users', $column));
        }
    }
}

class PlainInstallUser extends Authenticatable
{
    protected $table = 'users';
}

class TraitOnlyUser extends Authenticatable
{
    use HasCmsRoles;

    protected $table = 'users';
}
