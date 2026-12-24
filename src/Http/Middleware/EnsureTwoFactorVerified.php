<?php

namespace Minio\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Minio\Models\TwoFactorCredential;
use Symfony\Component\HttpFoundation\Response;

/**
 * Holds back the admin for users who turned on two-factor authentication
 * until they have entered a code in this session. JSON calls get a 423 the
 * React admin turns into the code prompt; browser navigations still load the
 * shell, which shows the prompt itself.
 */
class EnsureTwoFactorVerified
{
    public const SESSION_KEY = 'minio.two_factor_verified';

    public static function isPending(Request $request): bool
    {
        $user = $request->user();

        if (! $user || $request->session()->get(self::SESSION_KEY) === $user->getKey()) {
            return false;
        }

        return TwoFactorCredential::where('user_id', $user->getKey())->whereNotNull('confirmed_at')->exists();
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (self::isPending($request) && ($request->expectsJson() || ! $request->isMethod('GET'))) {
            return response()->json(['message' => __('security.two_factor.required'), 'two_factor_required' => true], 423);
        }

        return $next($request);
    }
}
