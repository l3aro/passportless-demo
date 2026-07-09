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

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->bearerToken()) {
            $accessToken = $request->cookie($this->cookies->accessCookieName());

            if (is_string($accessToken) && $accessToken !== '') {
                $request->headers->set('Authorization', 'Bearer '.$accessToken);
            }
        }

        return $next($request);
    }
}
