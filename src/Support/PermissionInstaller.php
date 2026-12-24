<?php

namespace Minio\Support;

use Minio\Models\Permission;
use Minio\Models\Role;

/**
 * Creates permissions introduced after the first release (idempotent) and
 * grants them to the given roles, so upgrading installs get them too. The
 * super-admin role bypasses permission checks and needs no grant.
 */
class PermissionInstaller
{
    /**
     * @param  array<string, array{name: array<string,string>, group: array<string,string>, description?: array<string,string>}>  $permissions  keyed by slug
     * @param  array<int, string>  $roles  role slugs that receive every permission
     */
    public static function install(array $permissions, array $roles = ['admin']): void
    {
        $created = [];

        foreach ($permissions as $slug => $definition) {
            $created[] = Permission::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $definition['name'],
                    'group' => $definition['group'],
                    'description' => $definition['description'] ?? $definition['name'],
                    'is_system' => true,
                ],
            )->getKey();
        }

        foreach ($roles as $roleSlug) {
            Role::where('slug', $roleSlug)->first()?->permissions()->syncWithoutDetaching($created);
        }
    }
}
