<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class StaffMeController
{
    public function __invoke(Request $request): JsonResponse
    {
        $staff = $request->user('passportless-admin');

        return response()->json([
            'user' => [
                'id' => $staff->id,
                'name' => $staff->name,
                'email' => $staff->email,
            ],
        ]);
    }
}
