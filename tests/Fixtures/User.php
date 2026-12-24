<?php

namespace Minio\Tests\Fixtures;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Minio\Contracts\CmsUser;
use Minio\Traits\HasCmsRoles;

/**
 * The user model of a host application that installed the CMS.
 */
class User extends Authenticatable implements CmsUser
{
    /** @use HasFactory<UserFactory> */
    use HasCmsRoles, HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
        'locale',
        'timezone',
        'notes',
        'email_verified_at',
        'phone_verified_at',
        'last_login_at',
        'blocked_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'blocked_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function newFactory(): Factory
    {
        return UserFactory::new();
    }
}
