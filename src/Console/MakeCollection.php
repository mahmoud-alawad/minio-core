<?php

namespace Minio\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class MakeCollection extends Command
{
    protected $signature = 'minio:make-collection
        {name : Collection name, e.g. services}
        {--model : Also create an Eloquent model with migration and factory}
        {--force : Overwrite an existing collection class}';

    protected $description = 'Create a collection definition class (and optionally its Eloquent model)';

    public function handle(Filesystem $files): int
    {
        $key = Str::snake(Str::pluralStudly((string) $this->argument('name')));
        $singular = Str::studly(Str::singular($key));
        $class = $singular.'Collection';
        $path = app_path("Cms/Collections/{$class}.php");

        if ($files->exists($path) && ! $this->option('force')) {
            $this->components->error("{$class} already exists.");

            return self::FAILURE;
        }

        $model = $this->option('model');

        if ($model) {
            $this->call('make:model', ['name' => $singular, '--migration' => true, '--factory' => true, '--no-interaction' => true]);
        }

        $files->ensureDirectoryExists(dirname($path));
        $files->put($path, $this->stub($class, $key, $singular, (bool) $model));

        $this->components->info("Created app/Cms/Collections/{$class}.php");
        $this->line('It is picked up automatically; no provider or config change is needed.');
        $this->line('Then run: php artisan minio:sync-collections');

        return self::SUCCESS;
    }

    protected function stub(string $class, string $key, string $singular, bool $withModel): string
    {
        $model = $withModel ? "\n            ->model(\\App\\Models\\{$singular}::class)" : '';
        $label = Str::headline($key);

        return <<<PHP
<?php

namespace App\Cms\Collections;

use Minio\Collections\Collection;
use Minio\Collections\CollectionDefinition;
use Minio\Collections\Fields\Text;
use Minio\Collections\Fields\Textarea;

class {$class} implements CollectionDefinition
{
    public static function definition(): Collection
    {
        return Collection::make('{$key}')
            ->label('{$label}'){$model}
            ->fields([
                Text::make('title')->required(),
                Textarea::make('description'),
            ])
            ->columns(['title']);
    }
}

PHP;
    }
}
