<?php

namespace Minio\Plugins;

use Illuminate\Contracts\Container\Container;
use Minio\CmsManager;

class PluginManager
{
    /** @var array<string, Plugin> */
    protected array $plugins = [];

    /** @var array<int, class-string<Plugin>|Plugin> */
    protected array $pending = [];

    protected bool $booted = false;

    protected ?CmsManager $cms = null;

    public function __construct(protected Container $app) {}

    /**
     * @param  class-string<Plugin>|Plugin  $plugin
     */
    public function add(Plugin|string $plugin): void
    {
        if ($this->booted) {
            $this->boot($plugin);

            return;
        }

        $this->pending[] = $plugin;
    }

    /**
     * Registers every queued plugin (and the ones in config("cms.plugins")).
     */
    public function bootAll(CmsManager $cms): void
    {
        $this->booted = true;
        $this->cms = $cms;

        $queued = [...(array) config('cms.plugins', []), ...$this->pending];
        $this->pending = [];

        foreach ($queued as $plugin) {
            $this->boot($plugin);
        }
    }

    /**
     * @param  class-string<Plugin>|Plugin  $plugin
     */
    protected function boot(Plugin|string $plugin): void
    {
        $instance = is_string($plugin) ? $this->app->make($plugin) : $plugin;
        $disabled = (array) config('cms.disabled_plugins', []);

        if (isset($this->plugins[$instance->name()])
            || in_array($instance->name(), $disabled, true)
            || in_array($instance::class, $disabled, true)) {
            return;
        }

        $this->plugins[$instance->name()] = $instance;
        $instance->register($this->cms ?? $this->app->make(CmsManager::class));
    }

    /**
     * @return array<string, Plugin>
     */
    public function all(): array
    {
        return $this->plugins;
    }
}
