<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use l3aro\Passportless\PassportlessCookieManager;
use Symfony\Component\HttpFoundation\Response;

class VerifyPassportlessCsrf
{
    public function __construct(
        protected PassportlessCookieManager $cookies,
    ) {}

    public function handle(Request $request, Closure $next, ?string $guard = null): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $cookies = $guard !== null
            ? $this->cookies->forGuard($guard)
            : $this->cookies;

        $cookieToken = $request->cookie($cookies->csrfCookieName());
        $headerToken = $request->header('X-CSRF-TOKEN');

        if (! is_string($cookieToken) || $cookieToken === ''
            || ! is_string($headerToken) || $headerToken === ''
            || ! hash_equals($cookieToken, $headerToken)) {
            return response()->json(['message' => 'CSRF token mismatch.'], 419);
        }

        return $next($request);
    }
}
