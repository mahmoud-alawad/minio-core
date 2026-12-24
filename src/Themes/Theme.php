<?php

namespace Minio\Themes;

use Illuminate\Support\Str;

/**
 * A theme found on disk: a folder with a theme.json manifest and, usually,
 * a resources/views directory that overrides the public site templates.
 */
class Theme
{
    /**
     * @param  array<string, mixed>  $manifest
     */
    public function __construct(
        public readonly string $name,
        public readonly string $path,
        protected array $manifest = [],
    ) {}

    public function title(): string
    {
        return (string) ($this->manifest['title'] ?? Str::headline($this->name));
    }

    public function version(): ?string
    {
        return isset($this->manifest['version']) ? (string) $this->manifest['version'] : null;
    }

    public function description(): ?string
    {
        return isset($this->manifest['description']) ? (string) $this->manifest['description'] : null;
    }

    /**
     * Name of the theme this one extends, whose views are used for every
     * template this theme does not provide.
     */
    public function parent(): ?string
    {
        $parent = $this->manifest['parent'] ?? null;

        return is_string($parent) && $parent !== '' ? $parent : null;
    }

    public function viewsPath(): string
    {
        return $this->path.'/resources/views';
    }

    /**
     * Vite entry points of the theme, relative to the application base path
     * (the theme.json lists them relative to the theme folder).
     *
     * @return array<int, string>
     */
    public function viteEntries(): array
    {
        $basePath = rtrim(base_path(), '/').'/';

        return array_values(array_map(
            fn (string $entry): string => Str::after(
                $this->path.'/'.ltrim($entry, '/'),
                $basePath,
            ),
            array_filter((array) ($this->manifest['vite'] ?? []), 'is_string'),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'title' => $this->title(),
            'version' => $this->version(),
            'description' => $this->description(),
            'parent' => $this->parent(),
            'path' => $this->path,
        ];
    }
}
