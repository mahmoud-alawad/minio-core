<?php

namespace Minio\Traits;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Minio\Models\Role;

/**
 * Roles, permissions and account status for the application's user model.
 * Add it to the user model configured in auth.providers.users.model:
 *
 *   use Minio\Traits\HasCmsRoles;
 *
 *   class User extends Authenticatable
 *   {
 *       use HasCmsRoles;
 *   }
 *
 * The extra users columns it relies on are created by the package migrations
 * (only where they are missing).
 */
trait HasCmsRoles
{
    /**
     * Makes the account columns fillable and cast without the host model
     * having to list them.
     */
    public function initializeHasCmsRoles(): void
    {
        $this->mergeFillable([
            'phone',
            'address',
            'locale',
            'timezone',
            'notes',
            'phone_verified_at',
            'last_login_at',
            'blocked_at',
        ]);

        $this->mergeCasts([
            'phone_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'blocked_at' => 'datetime',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Roles
    |--------------------------------------------------------------------------
    */

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * @param  string|array<int, string>  $roles
     */
    public function hasRole(string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];

        return $this->roles()
            ->whereIn('slug', $roles)
            ->exists();
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        return $this->hasRole($roles);
    }

    /**
     * @param  array<int, string>  $roles
     */
    public function hasAllRoles(array $roles): bool
    {
        if ($roles === []) {
            return true;
        }

        return $this->roles()
            ->whereIn('slug', $roles)
            ->count() === count($roles);
    }

    public function isAdmin(): bool
    {
        return $this->hasAnyRole(['super-admin', 'admin']);
    }

    /*
    |--------------------------------------------------------------------------
    | Permissions
    |--------------------------------------------------------------------------
    */

    public function hasPermission(string $permission): bool
    {
        // The super admin bypasses every permission check.
        if ($this->hasRole('super-admin')) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', function ($query) use ($permission) {
                $query->where('slug', $permission);
            })
            ->exists();
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $permissions
     */
    public function hasAllPermissions(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (! $this->hasPermission($permission)) {
                return false;
            }
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Account status
    |--------------------------------------------------------------------------
    */

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function isEmailVerified(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function isPhoneVerified(): bool
    {
        return $this->phone_verified_at !== null;
    }

    public function isVerified(): bool
    {
        return $this->isEmailVerified();
    }

    public function block(): void
    {
        $this->forceFill(['blocked_at' => now()])->save();
    }

    public function unblock(): void
    {
        $this->forceFill(['blocked_at' => null])->save();
    }

    public function markPhoneAsVerified(): void
    {
        $this->forceFill(['phone_verified_at' => now()])->save();
    }

    public function markLogin(): void
    {
        $this->forceFill(['last_login_at' => now()])->save();
    }
}
