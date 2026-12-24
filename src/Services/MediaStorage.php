<?php

namespace Minio\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Minio\Events\MediaDeleted;
use Minio\Events\MediaUploaded;
use Minio\Events\MediaUploading;
use Minio\Facades\Cms;
use Minio\Models\Media;
use Minio\Services\Admin\SvgSanitizer;
use RuntimeException;
use UnexpectedValueException;

/**
 * The single place that stores uploaded files and removes them, shared by
 * the media library and by the image/file fields of the admin forms. Every
 * file the CMS stores is mirrored into the media library, so anything
 * uploaded from a form also shows up under Media.
 *
 * Extension points (see docs/EXTENDING.md):
 *
 *   Filters  media.allowed_mimes, media.mime_map, media.directory,
 *            media.filename, media.deleting
 *   Events   MediaUploading, MediaUploaded, MediaDeleted
 */
class MediaStorage
{
    /**
     * Extension => MIME type the file is expected to be detected as. Used
     * only when an upload asks for the check (see store()). Change it with
     * the "media.mime_map" filter.
     *
     * @var array<string, string>
     */
    public const DEFAULT_MIME_MAP = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif',
        'svg' => 'image/svg+xml', 'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'txt' => 'text/plain', 'csv' => 'text/csv',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogg' => 'video/ogg',
        'mp3' => 'audio/mpeg', 'wav' => 'audio/wav',
    ];

    /**
     * The file extensions accepted for uploads, after the
     * "media.allowed_mimes" filter. (Despite the name, which follows the
     * `cms.uploads.media_mimes` setting, the entries are extensions.)
     *
     * @return array<int, string>
     */
    public function allowedExtensions(?UploadedFile $file = null): array
    {
        $allowed = Cms::applyFilters(
            'media.allowed_mimes',
            array_values((array) config('cms.uploads.media_mimes', [])),
            $file,
        );

        if (! is_array($allowed)) {
            throw new UnexpectedValueException('The [media.allowed_mimes] filter must return an array of file extensions.');
        }

        return array_values(array_map(fn ($extension) => strtolower((string) $extension), $allowed));
    }

    /**
     * Stores an uploaded file and registers it in the media library.
     *
     * @param  string  $directory  Directory on the disk (before the "media.directory" filter).
     * @param  string|null  $disk  Defaults to media_disk().
     * @param  bool  $verifyMime  Also require the detected MIME type to match the one expected
     *                            for the file's extension. The media library asks for it; the
     *                            form fields never did, and keep not doing so.
     *
     * @throws ValidationException When the extension is not allowed or, if requested, the MIME type does not match.
     */
    public function store(UploadedFile $file, string $directory, ?string $disk = null, bool $verifyMime = false): Media
    {
        $disk ??= media_disk();
        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension());

        // An empty allow-list means "no restriction".
        $allowed = $this->allowedExtensions($file);

        if ($allowed !== [] && ! in_array($extension, $allowed, true)) {
            throw ValidationException::withMessages([
                'files' => "File type '{$extension}' is not allowed.",
            ]);
        }

        if ($verifyMime) {
            $expectedMime = $this->mimeMap($file)[$extension] ?? null;

            if ($expectedMime !== null && $mimeType !== $expectedMime) {
                throw ValidationException::withMessages([
                    'files' => "File type mismatch for '{$originalName}'.",
                ]);
            }
        }

        $directory = $this->filterString('media.directory', $directory, $file, $disk);

        // The filename filter runs on the original name, before the
        // duplicate check, so the final name is still guaranteed unique.
        $name = $this->filterString('media.filename', $originalName, $file, $disk, $directory);
        $name = basename(str_replace('\\', '/', $name));

        if ($name === '' || $name === '.' || $name === '..') {
            throw new UnexpectedValueException('The [media.filename] filter returned an empty or invalid file name.');
        }

        $name = $this->uniqueName($name, (int) $file->getSize(), $disk);

        MediaUploading::dispatch($file, $disk, $directory, $name);

        // After the event, so nothing can reintroduce active content.
        if (SvgSanitizer::isSvg($name, $mimeType)) {
            $this->sanitizeSvg($file);
        }

        $path = $file->storeAs($directory, $name, $disk);

        if ($path === false) {
            throw new RuntimeException("Could not store [{$name}] on disk [{$disk}].");
        }

        $media = Media::create([
            'disk' => $disk,
            'path' => $path,
            'name' => $name,
            'mime_type' => $mimeType,
            'size' => $file->getSize(),
            'uploaded_by' => Auth::id(),
        ]);

        app(ImageProcessor::class)->process($media);

        MediaUploaded::dispatch($media);

        return $media;
    }

    /**
     * Deletes a media item: its file, its record, then announces it with
     * MediaDeleted. A "media.deleting" filter returning false blocks it.
     * Returns whether the item was deleted.
     */
    public function delete(Media $media): bool
    {
        // Only an explicit false blocks, so a callback that forgets to
        // return its value cannot silently lock deletion for everyone.
        if (Cms::applyFilters('media.deleting', true, $media) === false) {
            return false;
        }

        $this->deleteFile($media->path, $media->disk);
        app(ImageProcessor::class)->deleteVariants($media);

        $media->delete();

        MediaDeleted::dispatch($media);

        return true;
    }

    /**
     * Removes a file from a disk without touching the media library. Used
     * when a form field's previous file is replaced or cleared.
     */
    public function deleteFile(string $path, ?string $disk = null): void
    {
        Storage::disk($disk ?? media_disk())->delete($path);
    }

    /**
     * @return array<string, string>
     */
    private function mimeMap(UploadedFile $file): array
    {
        $map = Cms::applyFilters('media.mime_map', self::DEFAULT_MIME_MAP, $file);

        if (! is_array($map)) {
            throw new UnexpectedValueException('The [media.mime_map] filter must return an array of extension => MIME type.');
        }

        return $map;
    }

    private function filterString(string $hook, string $value, mixed ...$context): string
    {
        $result = Cms::applyFilters($hook, $value, ...$context);

        if (! is_string($result)) {
            throw new UnexpectedValueException("The [{$hook}] filter must return a string.");
        }

        return $result;
    }

    /**
     * Returns a unique file name by appending (1), (2), etc. when a media
     * entry with the same name and size already exists on the disk.
     */
    private function uniqueName(string $name, int $size, string $disk): string
    {
        $exists = fn (string $candidate): bool => Media::where('name', $candidate)
            ->where('size', $size)
            ->where('disk', $disk)
            ->exists();

        if (! $exists($name)) {
            return $name;
        }

        $extension = pathinfo($name, PATHINFO_EXTENSION);
        $base = $extension !== '' ? substr($name, 0, -(strlen($extension) + 1)) : $name;

        $counter = 1;

        do {
            $candidate = $extension !== '' ? "{$base}-({$counter}).{$extension}" : "{$base}-({$counter})";
            $counter++;
        } while ($exists($candidate));

        return $candidate;
    }

    /**
     * Reads the uploaded SVG and sanitizes it in place.
     */
    private function sanitizeSvg(UploadedFile $file): void
    {
        $svg = file_get_contents($file->getRealPath());

        if ($svg === false) {
            return;
        }

        $sanitized = app(SvgSanitizer::class)->sanitize($svg);

        if ($sanitized === null || $sanitized === '') {
            return;
        }

        file_put_contents($file->getRealPath(), $sanitized);
    }
}
