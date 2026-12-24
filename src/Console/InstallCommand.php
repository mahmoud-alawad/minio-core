<?php

namespace Minio\Console;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Minio\Database\Seeders\EmailTemplateSeeder;
use Minio\Database\Seeders\RolePermissionSeeder;
use Minio\Models\Role;
use Minio\Traits\HasCmsRoles;

class InstallCommand extends Command
{
    protected $signature = 'minio:install
        {--name= : Name of the first administrator}
        {--email= : Email of the first administrator}
        {--password= : Password of the first administrator (asked when omitted)}
        {--no-admin : Do not create an administrator}
        {--no-publish : Do not publish the config and the admin assets}
        {--force : Overwrite published files and run migrations in production}';

    protected $description = 'Install the Minio CMS: publish files, migrate, seed roles and create the first administrator';

    public function handle(): int
    {
        $userModel = (string) config('auth.providers.users.model');

        if (! $this->userModelIsReady($userModel)) {
            return self::FAILURE;
        }

        if (! $this->option('no-publish')) {
            $this->components->task('Publishing config and admin assets', function () {
                $this->callSilent('vendor:publish', ['--tag' => 'minio-config', '--force' => (bool) $this->option('force')]);
                $this->callSilent('vendor:publish', ['--tag' => 'minio-assets', '--force' => true]);
            });
        }

        $this->call('migrate', ['--force' => (bool) $this->option('force') || ! $this->laravel->isProduction()]);

        $this->components->task('Seeding roles, permissions and email templates', function () {
            $this->callSilent('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);
            $this->callSilent('db:seed', ['--class' => EmailTemplateSeeder::class, '--force' => true]);
        });

        $this->components->task('Creating collection permissions', fn () => $this->callSilent('minio:sync-collections'));

        if (! file_exists(public_path('storage'))) {
            $this->components->task('Linking storage', fn () => $this->callSilent('storage:link'));
        }

        if (! $this->option('no-admin')) {
            $this->createAdministrator($userModel);
        }

        $this->warnIfAssetsAreMissing();

        $this->newLine();
        $this->components->info('Minio is installed. Admin panel: '.url('/'.trim((string) config('cms.admin_prefix', 'admin'), '/').'/login'));

        return self::SUCCESS;
    }

    /**
     * The panel checks roles and permissions on the user model, so it has to
     * use the HasCmsRoles trait before anything is installed.
     */
    protected function userModelIsReady(string $userModel): bool
    {
        if ($userModel !== '' && class_exists($userModel) && in_array(HasCmsRoles::class, class_uses_recursive($userModel), true)) {
            return true;
        }

        $this->components->error('The user model ['.($userModel ?: 'none configured').'] does not use the HasCmsRoles trait.');
        $this->line('  Add it to your user model, then run this command again:');
        $this->newLine();
        $this->line('    use Minio\Traits\HasCmsRoles;');
        $this->newLine();
        $this->line('    class User extends Authenticatable');
        $this->line('    {');
        $this->line('        use HasCmsRoles;');
        $this->line('    }');
        $this->newLine();

        return false;
    }

    protected function createAdministrator(string $userModel): void
    {
        $email = $this->option('email');
        $askForDetails = $email === null && $this->input->isInteractive();

        /** @var class-string<Model> $userModel */
        if ($email === null && $this->administratorExists($userModel)) {
            $this->components->info('A super admin already exists; skipping the administrator step.');

            return;
        }

        $email ??= $askForDetails ? $this->ask('Administrator email', 'admin@example.com') : null;

        if (! $email) {
            $this->components->warn('No administrator created: pass --email and --password, or run the command interactively.');

            return;
        }

        $password = $this->option('password') ?? ($this->input->isInteractive() ? $this->secret('Administrator password (min. 8 characters)') : null);

        if (! $password || strlen((string) $password) < 8) {
            $this->components->error('The administrator password is required and needs at least 8 characters.');

            return;
        }

        $name = $this->option('name') ?? ($askForDetails ? $this->ask('Administrator name', 'Admin') : 'Admin');

        $user = $userModel::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => Hash::make($password), 'email_verified_at' => now()],
        );

        $user->roles()->syncWithoutDetaching([Role::where('slug', 'super-admin')->firstOrFail()->id]);

        $this->components->info("Administrator [{$email}] is ready.");
    }

    /**
     * @param  class-string<Model>  $userModel
     */
    protected function administratorExists(string $userModel): bool
    {
        return $userModel::query()->whereHas('roles', fn ($query) => $query->where('slug', 'super-admin'))->exists();
    }

    protected function warnIfAssetsAreMissing(): void
    {
        if (! file_exists(public_path('vendor/minio/build/manifest.json'))) {
            $this->components->warn('The admin assets are not built or published: the panel will not load. Run `php artisan vendor:publish --tag=minio-assets --force`, or build them with `npm run build` inside the package when developing.');
        }
    }
}
