<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use l3aro\Passportless\Facades\Passportless;
use l3aro\Passportless\PassportlessCookieManager;
use l3aro\Passportless\Support\NewTokenPair;

class AuthController extends Controller
{
    public function __construct(
        protected PassportlessCookieManager $cookies,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $pair = $user->createTokenPair('browser-spa');

        return $this->tokenPairResponse($user, $pair);
    }

    public function refresh(Request $request): JsonResponse
    {
        $plainRefresh = $request->cookie($this->cookies->refreshCookieName());

        if (! is_string($plainRefresh) || $plainRefresh === '') {
            return $this->clearAuthCookies(
                response()->json(['message' => 'Unauthenticated.'], 401)
            );
        }

        $pair = Passportless::refreshToken($plainRefresh);

        if (! $pair instanceof NewTokenPair) {
            return $this->clearAuthCookies(
                response()->json(['message' => 'Unauthenticated.'], 401)
            );
        }

        $user = $pair->accessToken->accessToken->tokenable;

        if (! $user instanceof User) {
            return $this->clearAuthCookies(
                response()->json(['message' => 'Unauthenticated.'], 401)
            );
        }

        return $this->tokenPairResponse($user, $pair);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user('passportless');

        if ($user instanceof User) {
            $this->revokeCurrentSession($user);
        } else {
            $this->revokeFromRefreshCookie($request);
        }

        return $this->clearAuthCookies(
            response()->json(['message' => 'Logged out.'])
        );
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => $this->userPayload($user),
        ]);
    }

    protected function tokenPairResponse(User $user, NewTokenPair $pair): JsonResponse
    {
        $csrf = Str::random(40);

        return response()
            ->json([
                'user' => $this->userPayload($user),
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

    protected function revokeCurrentSession(User $user): void
    {
        $accessToken = $user->currentAccessToken();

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

    protected function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];
    }
}
