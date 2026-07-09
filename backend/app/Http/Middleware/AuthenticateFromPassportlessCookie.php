<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use l3aro\Passportless\PassportlessCookieManager;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateFromPassportlessCookie
{
    public function __construct(
        protected PassportlessCookieManager $cookies,
    ) {}

    public function handle(Request $request, Closure $next, ?string $guard = null): Response
    {
        $cookies = $guard !== null
            ? $this->cookies->forGuard($guard)
            : $this->cookies;

        $accessToken = $request->cookie($cookies->accessCookieName());

        if (is_string($accessToken) && $accessToken !== '') {
            // Guard-scoped middleware always prefers that guard's cookie so a
            // concurrent user session does not shadow staff auth.
            if ($guard !== null || ! $request->bearerToken()) {
                $request->headers->set('Authorization', 'Bearer '.$accessToken);
            }
        }

        return $next($request);
    }
}
