<?php

use Illuminate\Support\Facades\Storage;
use Minio\Facades\Cms;
use Minio\Models\Media;

if (! function_exists('bracket_name')) {
    /**
     * Convert a dot-notated field name to HTML bracket notation.
     *
     * "highlights.0.title" -> "highlights[0][title]"
     *
     * Used by the admin UI components so nested (e.g. repeater) fields
     * submit as proper arrays while old()/error lookups keep using the
     * dot-notated key.
     */
    function bracket_name(string $name): string
    {
        $parts = explode('.', $name);

        $first = array_shift($parts);

        if (empty($parts)) {
            return $first;
        }

        return $first.collect($parts)
            ->map(fn (string $part) => "[{$part}]")
            ->implode('');
    }
}

if (! function_exists('field_id')) {
    /**
     * Deterministic DOM id for an admin field name.
     *
     * "highlights.0.title" -> "highlights-0-title"
     */
    function field_id(string $name, ?string $override = null): string
    {
        return $override ?? str_replace(['.', '[', ']'], ['-', '-', ''], $name);
    }
}

if (! function_exists('admin_input_class')) {
    /**
     * Shared Tailwind classes for admin text-like inputs
     * (text, email, password, number, date, url, textarea, select...).
     */
    function admin_input_class(): string
    {
        return 'block w-full appearance-none rounded-lg border border-neutral-300 bg-white py-1.5 px-2.5 '
            .'text-sm leading-[1.125rem] text-neutral-900 shadow-ui-sm outline-none transition '
            .'placeholder:text-neutral-500 antialiased disabled:opacity-50 read-only:border-dashed '
            .'read-only:bg-neutral-50 focus:border-neutral-900 focus:ring-2 focus:ring-neutral-900/10';
    }
}

if (! function_exists('media_disk')) {
    /**
     * The configured filesystem disk (config/filesystems.php) that
     * built-in image/file fields and the media library use by default.
     * Centralizes what used to be a "public" literal scattered across
     * views and services, so switching disks (e.g. to S3) is one env var.
     *
     * The "media.disk" filter can change it at runtime (e.g. one disk per
     * tenant). Uploads and the URLs of stored files both read it, so they
     * stay consistent; but a form field stores only a file's path, not its
     * disk, so changing the disk later makes existing field values resolve
     * against the new one.
     */
    function media_disk(): string
    {
        $disk = Cms::applyFilters('media.disk', config('cms.media_disk', 'public'));

        if (! is_string($disk) || $disk === '') {
            throw new UnexpectedValueException('The [media.disk] filter must return a disk name.');
        }

        return $disk;
    }
}

if (! function_exists('media_url')) {
    /**
     * Public URL of a stored file, on the given disk (default media_disk()).
     * Use it wherever a view prints the path of an image or file field.
     * Returns an empty string for an empty path.
     *
     * The "media.url" filter receives the URL, the path and the disk, and
     * can rewrite it: serve files from a CDN, return a signed URL.
     */
    function media_url(?string $path, ?string $disk = null): string
    {
        if ($path === null || $path === '') {
            return '';
        }

        $disk ??= media_disk();

        $url = Cms::applyFilters(
            'media.url',
            Storage::disk($disk)->url($path),
            $path,
            $disk,
        );

        if (! is_string($url)) {
            throw new UnexpectedValueException('The [media.url] filter must return a string.');
        }

        return $url;
    }
}

if (! function_exists('form_upload_disk')) {
    /**
     * The private filesystem disk that public form uploads are stored on.
     * Files there are served only through the admin download route.
     */
    function form_upload_disk(): string
    {
        return config('cms.uploads.form_disk', 'local');
    }
}

if (! function_exists('media_record')) {
    /**
     * The media library record behind a stored path (memoised per request).
     */
    function media_record(?string $path): ?Media
    {
        static $cache = [];

        if ($path === null || $path === '') {
            return null;
        }

        return $cache[$path] ??= Media::where('path', $path)->first();
    }
}

if (! function_exists('media_alt')) {
    /**
     * Alternative text of a library image, found by its stored path.
     */
    function media_alt(?string $path, ?string $locale = null): string
    {
        return media_record($path)?->altText($locale) ?? '';
    }
}

if (! function_exists('media_variant_url')) {
    /**
     * URL of a resized variant ("thumb", "medium", "large") of a library
     * image, falling back to the original file.
     */
    function media_variant_url(?string $path, string $variant): string
    {
        $media = media_record($path);

        return $media ? $media->url($variant) : media_url($path);
    }
}
