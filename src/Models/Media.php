<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = [
        'disk',
        'path',
        'name',
        'mime_type',
        'size',
        'uploaded_by',
        'alt',
        'caption',
        'width',
        'height',
        'focal_x',
        'focal_y',
        'folder_id',
        'variants',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'alt' => 'array',
            'variants' => 'array',
            'focal_x' => 'float',
            'focal_y' => 'float',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'uploaded_by');
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    /**
     * The file's URL, or that of a resized variant ("thumb", "medium", ...)
     * when it exists; the original is the fallback.
     */
    public function url(?string $variant = null): string
    {
        $path = $variant !== null ? ($this->variants[$variant]['path'] ?? null) : null;

        return media_url($path ?? $this->path, $this->disk);
    }

    /**
     * Alternative text in the given (or current) locale.
     */
    public function altText(?string $locale = null): string
    {
        $alt = (array) $this->alt;

        return (string) ($alt[$locale ?? app()->getLocale()] ?? $alt[config('app.fallback_locale')] ?? reset($alt) ?: '');
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}
