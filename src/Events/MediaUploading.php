<?php

namespace Minio\Events;

use Illuminate\Http\UploadedFile;

/**
 * Dispatched just before an uploaded file is stored, whether it comes from
 * the media library or from an image/file field of a form. Everything is
 * already decided at this point (disk, directory and final file name, after
 * the "media.directory" and "media.filename" filters).
 *
 * This is the place to process the file itself. `$file` points at the
 * temporary upload, so a listener can rewrite it in place (resize or
 * recompress an image, strip EXIF data) and the processed version is what
 * gets stored. A listener can also refuse the file by throwing; nothing is
 * stored and no media record is created.
 *
 * SVG files are sanitized after this event, so a listener cannot
 * reintroduce active content.
 *
 * It carries an UploadedFile, which cannot be serialized, so listeners must
 * run synchronously: do not make them implement ShouldQueue. Use
 * MediaUploaded for work that can be queued.
 */
class MediaUploading extends CmsEvent
{
    public function __construct(
        public readonly UploadedFile $file,
        public readonly string $disk,
        public readonly string $directory,
        public readonly string $name,
    ) {}
}
