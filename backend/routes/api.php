<?php

use App\Actions\Auth\AuthenticateStaff;
use App\Actions\Auth\AuthenticateUser;
use App\Http\Controllers\Auth\MeController;
use App\Http\Controllers\Auth\StaffMeController;
use Illuminate\Support\Facades\Route;

Route::passportlessSpaAuth(
    prefix: 'auth',
    guard: 'passportless',
    authenticate: AuthenticateUser::class,
);

Route::middleware('auth:passportless')->prefix('auth')->group(function (): void {
    Route::get('/me', MeController::class);
});

Route::passportlessSpaAuth(
    prefix: 'auth/admin',
    guard: 'passportless-admin',
    authenticate: AuthenticateStaff::class,
);

Route::middleware('auth:passportless-admin')->prefix('auth/admin')->group(function (): void {
    Route::get('/me', StaffMeController::class);
});
