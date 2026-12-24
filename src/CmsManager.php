<?php

namespace Minio;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Minio\Collections\Collection;
use Minio\Collections\CollectionDefinition;
use Minio\Collections\CollectionRegistry;
use Minio\Collections\Fields\Field;
use Minio\Events\CmsBooting;
use Minio\Hooks\HookManager;
use Minio\Plugins\Plugin;
use Minio\Plugins\PluginManager;

/**
 * The single entry point for extending the CMS (the Cms facade): code
 * collections, plugins and, forwarded to HookManager, filters.
 */
class CmsManager
{
    public function __construct(
        protected HookManager $hooks,
        protected CollectionRegistry $collections,
        protected PluginManager $plugins,
        protected Dispatcher $events,
        protected Filesystem $files,
    ) {}

    /**
     * @param  Collection|class-string<CollectionDefinition>  $collection
     */
    public function collection(Collection|string $collection): static
    {
        $this->collections->register($collection);

        return $this;
    }

    /**
     * @param  class-string<Plugin>|Plugin  $plugin
     */
    public function plugin(Plugin|string $plugin): static
    {
        $this->plugins->add($plugin);

        return $this;
    }

    /**
     * Adds fields to an existing resource's form, e.g. "page" or "user".
     *
     * @param  array<int, Field>  $fields
     */
    public function addFields(string $resource, array $fields): static
    {
        $this->hooks->filter("{$resource}.fields", function (array $existing) use ($fields) {
            foreach ($fields as $field) {
                $existing[$field->name()] ??= $field->toArray();
            }

            return $existing;
        });

        return $this;
    }

    /**
     * Collects everything registered outside the providers, then registers
     * the plugins. Called once, after every service provider has booted:
     * CmsBooting listeners run first, then the classes found in
     * config("cms.discover") are picked up.
     */
    public function bootPlugins(): void
    {
        $this->events->dispatch(new CmsBooting($this));

        $this->discover('collections', CollectionDefinition::class, fn (string $class) => $this->collection($class));
        $this->discover('plugins', Plugin::class, fn (string $class) => $this->plugin($class));

        $this->plugins->bootAll($this);
    }

    /**
     * Registers every concrete class in a configured directory that
     * implements the given contract. The class name is derived from the
     * file path under app/, so the directory has to follow PSR-4.
     *
     * @param  class-string  $contract
     * @param  callable(class-string): mixed  $register
     */
    protected function discover(string $kind, string $contract, callable $register): void
    {
        $directory = config("cms.discover.{$kind}");

        if (! is_string($directory) || ! $this->files->isDirectory($directory)) {
            return;
        }

        foreach ($this->files->allFiles($directory) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relative = Str::after($file->getPathname(), rtrim(app_path(), '/').'/');
            $class = app()->getNamespace().str_replace(['/', '.php'], ['\\', ''], $relative);

            if (class_exists($class) && is_subclass_of($class, $contract) && ! (new \ReflectionClass($class))->isAbstract()) {
                $register($class);
            }
        }
    }

    /**
     * @param  array<int, mixed>  $arguments
     */
    public function __call(string $method, array $arguments): mixed
    {
        return $this->hooks->{$method}(...$arguments);
    }
}
