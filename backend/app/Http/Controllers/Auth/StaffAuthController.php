<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use l3aro\Passportless\Facades\Passportless;
use l3aro\Passportless\PassportlessCookieManager;
use l3aro\Passportless\Support\NewTokenPair;

class StaffAuthController extends Controller
{
    public const GUARD = 'passportless-admin';

    protected PassportlessCookieManager $cookies;

    public function __construct(PassportlessCookieManager $cookies)
    {
        $this->cookies = $cookies->forGuard(self::GUARD);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $staff = Staff::query()->where('email', $credentials['email'])->first();

        if (! $staff || ! Hash::check($credentials['password'], $staff->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $pair = $staff->createTokenPair('admin-browser', ['*'], self::GUARD);

        return $this->tokenPairResponse($staff, $pair);
    }

    public function refresh(Request $request): JsonResponse
    {
        $plainRefresh = $request->cookie($this->cookies->refreshCookieName());

        if (! is_string($plainRefresh) || $plainRefresh === '') {
            return $this->clearAuthCookies(
                response()->json(['message' => 'Unauthenticated.'], 401)
            );
        }

        $pair = Passportless::refreshToken($plainRefresh, null, self::GUARD);

        if (! $pair instanceof NewTokenPair) {
            return $this->clearAuthCookies(
                response()->json(['message' => 'Unauthenticated.'], 401)
            );
        }

        $staff = $pair->accessToken->accessToken->tokenable;

        if (! $staff instanceof Staff) {
            return $this->clearAuthCookies(
                response()->json(['message' => 'Unauthenticated.'], 401)
            );
        }

        return $this->tokenPairResponse($staff, $pair);
    }

    public function logout(Request $request): JsonResponse
    {
        $staff = $request->user(self::GUARD);

        if ($staff instanceof Staff) {
            $this->revokeCurrentSession($staff);
        } else {
            $this->revokeFromRefreshCookie($request);
        }

        return $this->clearAuthCookies(
            response()->json(['message' => 'Logged out.'])
        );
    }

    public function me(Request $request): JsonResponse
    {
        $staff = $request->user(self::GUARD);

        return response()->json([
            'user' => $this->staffPayload($staff),
        ]);
    }

    protected function tokenPairResponse(Staff $staff, NewTokenPair $pair): JsonResponse
    {
        $csrf = Str::random(40);

        return response()
            ->json([
                'user' => $this->staffPayload($staff),
                'csrf_token' => $csrf,
            ])
            ->withCookie($this->cookies->createAccessCookie($pair->plainTextAccessToken()))
            ->withCookie($this->cookies->createRefreshCookie($pair->plainTextRefreshToken()))
            ->withCookie($this->cookies->createCsrfCookie($csrf));
    }

    protected function clearAuthCookies(JsonResponse $response): JsonResponse
    {
        return $response
            ->withCookie($this->cookies->forgetAccessCookie())
            ->withCookie($this->cookies->forgetRefreshCookie())
            ->withCookie($this->cookies->forgetCsrfCookie());
    }

    protected function revokeCurrentSession(Staff $staff): void
    {
        $accessToken = $staff->currentAccessToken();

        if ($accessToken === null) {
            return;
        }

        $now = now();

        $accessToken->forceFill(['revoked_at' => $now])->save();

        $session = $accessToken->session;

        if ($session === null) {
            return;
        }

        $session->forceFill(['revoked_at' => $now])->save();
        $session->accessTokens()->whereNull('revoked_at')->update(['revoked_at' => $now]);
        $session->refreshTokens()->whereNull('revoked_at')->update(['revoked_at' => $now]);
    }

    protected function revokeFromRefreshCookie(Request $request): void
    {
        $plainRefresh = $request->cookie($this->cookies->refreshCookieName());

        if (! is_string($plainRefresh) || $plainRefresh === '') {
            return;
        }

        $refreshToken = Passportless::findRefreshToken($plainRefresh);

        if ($refreshToken === null) {
            return;
        }

        $now = now();
        $refreshToken->forceFill(['revoked_at' => $now])->save();

        $session = $refreshToken->session;

        if ($session === null) {
            return;
        }

        $session->forceFill(['revoked_at' => $now])->save();
        $session->accessTokens()->whereNull('revoked_at')->update(['revoked_at' => $now]);
        $session->refreshTokens()->whereNull('revoked_at')->update(['revoked_at' => $now]);
    }

    protected function staffPayload(Staff $staff): array
    {
        return [
            'id' => $staff->id,
            'name' => $staff->name,
            'email' => $staff->email,
        ];
    }
}
