<?php

namespace Minio\Contracts;

/**
 * What the CMS needs from the application's user model. The HasCmsRoles
 * trait implements all of it:
 *
 *   class User extends Authenticatable implements CmsUser
 *   {
 *       use HasCmsRoles;
 *   }
 */
interface CmsUser
{
    public function hasRole(string|array $roles): bool;

    public function hasPermission(string $permission): bool;

    public function isAdmin(): bool;
}
