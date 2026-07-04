<?php

namespace App\Domains\Identity\Http\Controllers\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Rotate the current access token (Sanctum has no native refresh token):
 * delete the presented token and issue a fresh one with the same abilities.
 */
class RefreshController
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $abilities = $user->currentAccessToken()->abilities ?? ['*'];

        $user->currentAccessToken()->delete();
        $token = $user->createToken('spa', $abilities)->plainTextToken;

        return response()->json(['token' => $token]);
    }
}
