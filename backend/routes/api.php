<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\StaffAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    Route::middleware('passportless.csrf')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::middleware('auth:passportless')->group(function (): void {
        Route::get('/me', [AuthController::class, 'me']);
    });

    Route::prefix('admin')->group(function (): void {
        Route::post('/login', [StaffAuthController::class, 'login']);
        Route::post('/refresh', [StaffAuthController::class, 'refresh']);

        Route::middleware('passportless.csrf:passportless-admin')->group(function (): void {
            Route::post('/logout', [StaffAuthController::class, 'logout']);
        });

        Route::middleware('auth:passportless-admin')->group(function (): void {
            Route::get('/me', [StaffAuthController::class, 'me']);
        });
    });
});
