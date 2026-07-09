<?php

use App\Http\Middleware\AuthenticateFromPassportlessCookie;
use App\Http\Middleware\VerifyPassportlessCsrf;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: [
            'passportless_csrf_token',
            'passportless_admin_csrf_token',
        ]);

        $middleware->api(prepend: [
            HandleCors::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            AuthenticateFromPassportlessCookie::class,
        ]);

        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: AuthenticateFromPassportlessCookie::class,
        );
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: VerifyPassportlessCsrf::class,
        );

        $middleware->alias([
            'passportless.cookie' => AuthenticateFromPassportlessCookie::class,
            'passportless.csrf' => VerifyPassportlessCsrf::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
