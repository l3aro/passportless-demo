<?php

namespace App\Actions\Auth;

use App\Models\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

final class AuthenticateStaff
{
    public function __invoke(Request $request): ?Staff
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $staff = Staff::query()->where('email', $credentials['email'])->first();

        if ($staff === null || ! Hash::check($credentials['password'], $staff->password)) {
            return null;
        }

        return $staff;
    }
}
