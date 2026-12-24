<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One record of a config-defined collection (config/admin.php "collections").
 * Every field lives in the "data" JSON column, but reads and writes go
 * through normal attributes ($item->title), so the admin CRUD treats it like
 * any model. The collection being worked on is set per request by
 * CollectionController via scopeTo().
 */
class CollectionItem extends Model
{
    protected $table = 'collection_items';

    protected $guarded = [];

    private const NATIVE = ['id', 'collection', 'data', 'created_at', 'updated_at'];

    private static ?string $activeCollection = null;

    public static function scopeTo(?string $collection): void
    {
        self::$activeCollection = $collection;
    }

    protected static function booted(): void
    {
        static::addGlobalScope('collection', function (Builder $query) {
            if (self::$activeCollection !== null) {
                $query->where('collection_items.collection', self::$activeCollection);
            }
        });

        static::creating(function (CollectionItem $item) {
            if (! isset($item->attributes['collection']) && self::$activeCollection !== null) {
                $item->attributes['collection'] = self::$activeCollection;
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        $raw = $this->attributes['data'] ?? null;

        return is_string($raw) ? (json_decode($raw, true) ?: []) : (array) $raw;
    }

    public function setAttribute($key, $value)
    {
        if (in_array($key, self::NATIVE, true) || str_contains((string) $key, '.')) {
            return parent::setAttribute($key, $value);
        }

        $data = $this->payload();
        $data[$key] = $value;
        $this->attributes['data'] = json_encode($data, JSON_UNESCAPED_UNICODE);

        return $this;
    }

    public function getAttribute($key)
    {
        if (in_array($key, self::NATIVE, true) || $this->relationLoaded($key) || method_exists($this, (string) $key)) {
            return parent::getAttribute($key);
        }

        return $this->payload()[$key] ?? parent::getAttribute($key);
    }
}
