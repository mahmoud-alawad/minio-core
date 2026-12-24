<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A personal access token for the content API. Only a SHA-256 hash is
 * stored: the plain value is shown once, when the token is created.
 */
class ApiToken extends Model
{
    public const ABILITIES = ['read', 'drafts'];

    protected $fillable = ['user_id', 'name', 'token_hash', 'abilities', 'last_used_at', 'expires_at'];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    /**
     * @param  array<int, string>  $abilities
     * @return array{token: self, plain: string}
     */
    public static function issue(int|string $userId, string $name, array $abilities, ?\DateTimeInterface $expiresAt = null): array
    {
        $plain = 'mcms_'.Str::random(40);

        $token = self::create([
            'user_id' => $userId,
            'name' => $name,
            'token_hash' => hash('sha256', $plain),
            'abilities' => array_values(array_intersect($abilities, self::ABILITIES)) ?: ['read'],
            'expires_at' => $expiresAt,
        ]);

        return ['token' => $token, 'plain' => $plain];
    }

    public static function findByPlain(string $plain): ?self
    {
        $token = self::where('token_hash', hash('sha256', $plain))->first();

        return $token && ($token->expires_at === null || $token->expires_at->isFuture()) ? $token : null;
    }

    public function can(string $ability): bool
    {
        return in_array($ability, (array) $this->abilities, true);
    }
}
