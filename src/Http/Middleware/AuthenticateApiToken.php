<?php

namespace Minio\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Minio\Models\ApiToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reads "Authorization: Bearer <token>" for the content API. With the
 * "required" parameter a missing or invalid token is a 401; without it the
 * request simply stays anonymous (public, published content only).
 */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $plain = $request->bearerToken();
        $token = $plain ? ApiToken::findByPlain($plain) : null;

        if ($token) {
            $token->forceFill(['last_used_at' => now()])->saveQuietly();
            $request->attributes->set('api_token', $token);
        } elseif ($mode === 'required' || $plain) {
            return response()->json(['message' => 'Invalid or expired token.'], 401);
        }

        return $next($request);
    }
}
