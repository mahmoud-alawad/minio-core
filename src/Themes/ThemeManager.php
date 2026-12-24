<?php

namespace Minio\Themes;

use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Factory as ViewFactory;
use Minio\Facades\Cms;

/**
 * Finds the themes in config("cms.themes.path") and puts the active one in
 * front of the view finder, so its templates win over the host's and the
 * package's ones. Templates a theme does not provide fall through, which
 * means a theme only has to ship the views it changes.
 *
 * The active theme is config("cms.themes.active"), passed through the
 * "theme.active" filter so it can be chosen at runtime (per tenant, per
 * domain).
 */
class ThemeManager
{
    /** @var array<string, Theme>|null */
    protected ?array $themes = null;

    protected ?Theme $active = null;

    /** @var array<int, string> */
    protected array $viewPaths = [];

    public function __construct(
        protected Filesystem $files,
        protected ViewFactory $views,
    ) {}

    /**
     * @return array<string, Theme>
     */
    public function all(): array
    {
        return $this->themes ??= $this->discover();
    }

    public function find(string $name): ?Theme
    {
        return $this->all()[$name] ?? null;
    }

    public function has(string $name): bool
    {
        return $this->find($name) !== null;
    }

    public function active(): ?Theme
    {
        return $this->active;
    }

    /**
     * Activates the configured theme. Does nothing when no theme is
     * configured, and falls back to the package views, with a warning in
     * the log, when the configured one does not exist.
     */
    public function boot(): void
    {
        $name = Cms::applyFilters('theme.active', config('cms.themes.active'));

        if (! is_string($name) || $name === '') {
            return;
        }

        if (! $this->has($name)) {
            logger()->warning("The CMS theme [{$name}] was not found in [".config('cms.themes.path').'].');

            return;
        }

        $this->activate($name);
    }

    /**
     * Makes a theme (and its parents) the one that renders the site. Any
     * theme activated before is deactivated first.
     */
    public function activate(string $name): Theme
    {
        $theme = $this->find($name)
            ?? throw new \InvalidArgumentException("The theme [{$name}] does not exist.");

        $this->deactivate();

        $chain = $this->chain($theme);

        foreach (array_reverse($chain) as $member) {
            if ($this->files->isDirectory($member->viewsPath())) {
                $this->views->getFinder()->prependLocation($member->viewsPath());
                $this->viewPaths[] = $member->viewsPath();
            }
        }

        $this->views->flushFinderCache();
        $this->active = $theme;

        return $theme;
    }

    /**
     * Restores the view finder to what it was before activate().
     */
    public function deactivate(): void
    {
        if ($this->viewPaths !== []) {
            $finder = $this->views->getFinder();
            $finder->setPaths(array_values(array_diff($finder->getPaths(), $this->viewPaths)));
            $this->views->flushFinderCache();
        }

        $this->viewPaths = [];
        $this->active = null;
    }

    /**
     * Vite entries the public layout loads: the active theme's when it
     * declares some (a theme brings its own CSS), the host's otherwise.
     *
     * @return array<int, string>
     */
    public function viteEntries(): array
    {
        $entries = $this->active?->viteEntries() ?? [];

        return $entries !== [] ? $entries : array_values((array) config('cms.frontend.vite', []));
    }

    /**
     * The theme followed by its ancestors, nearest first.
     *
     * @return array<int, Theme>
     */
    protected function chain(Theme $theme): array
    {
        $chain = [$theme];

        while (($parent = $theme->parent()) !== null) {
            $theme = $this->find($parent)
                ?? throw new \InvalidArgumentException("The parent theme [{$parent}] of [{$chain[0]->name}] does not exist.");

            if (in_array($theme, $chain, true)) {
                throw new \InvalidArgumentException("The theme [{$theme->name}] extends itself.");
            }

            $chain[] = $theme;
        }

        return $chain;
    }

    /**
     * @return array<string, Theme>
     */
    protected function discover(): array
    {
        $directory = config('cms.themes.path');

        if (! is_string($directory) || ! $this->files->isDirectory($directory)) {
            return [];
        }

        $themes = [];

        foreach ($this->files->directories($directory) as $path) {
            $manifest = $path.'/theme.json';

            if (! $this->files->exists($manifest)) {
                continue;
            }

            $data = json_decode($this->files->get($manifest), true);

            if (! is_array($data)) {
                continue;
            }

            $name = basename($path);
            $themes[$name] = new Theme($name, $path, $data);
        }

        ksort($themes);

        return $themes;
    }
}
