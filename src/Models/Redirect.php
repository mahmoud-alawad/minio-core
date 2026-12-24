<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    protected $fillable = ['from_path', 'to_path', 'status_code', 'hits', 'is_active', 'is_automatic'];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'hits' => 'integer',
            'is_active' => 'boolean',
            'is_automatic' => 'boolean',
        ];
    }

    public static function normalizePath(string $path): string
    {
        return '/'.trim(parse_url($path, PHP_URL_PATH) ?: $path, '/');
    }

    /**
     * Records that a page moved. Collapses chains (A->B then B->C becomes A->C)
     * and drops a redirect that would point back at itself.
     */
    public static function remember(string $from, string $to, bool $automatic = true): void
    {
        $from = self::normalizePath($from);
        $to = self::normalizePath($to);

        if ($from === $to) {
            return;
        }

        self::where('from_path', $to)->delete();
        self::where('to_path', $from)->update(['to_path' => $to]);

        self::updateOrCreate(
            ['from_path' => $from],
            ['to_path' => $to, 'status_code' => 301, 'is_active' => true, 'is_automatic' => $automatic],
        );
    }

    public static function matching(string $path): ?self
    {
        return self::where('from_path', self::normalizePath($path))->where('is_active', true)->first();
    }
}
