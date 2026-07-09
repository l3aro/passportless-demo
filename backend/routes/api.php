<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Middleware\AuthenticateFromPassportlessCookie;
use App\Http\Middleware\VerifyPassportlessCsrf;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    Route::middleware([
        AuthenticateFromPassportlessCookie::class,
        VerifyPassportlessCsrf::class,
    ])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::middleware([
        AuthenticateFromPassportlessCookie::class,
        'auth:passportless',
    ])->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
    });
});
