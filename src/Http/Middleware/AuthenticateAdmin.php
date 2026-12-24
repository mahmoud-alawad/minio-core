<?php

namespace Minio\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;

/**
 * Sends guests to the admin's own sign-in screen instead of the host
 * application's login, so the panel does not depend on the site's auth views.
 */
class AuthenticateAdmin extends Authenticate
{
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : route('admin.login');
    }
}
