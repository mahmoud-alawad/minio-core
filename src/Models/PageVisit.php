<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single recorded visit to the public site, captured by the
 * "site.track" middleware on the homepage, page and public form routes.
 *
 * The page relationship is nullable and soft: page_id is resolved at
 * request time for convenience, but analytics never depend on it — the
 * raw path column survives page deletion/unpublishing.
 */
class PageVisit extends Model
{
    use HasFactory;

    protected $fillable = [
        'page_id',
        'path',
        'locale',
        'referrer',
        'user_agent',
        'ip',
        'visited_at',
    ];

    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }
}