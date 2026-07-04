<?php

namespace App\Domains\Identity\Http\Controllers\Auth;

use App\Domains\Identity\Http\Requests\ChangePasswordRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ChangePasswordController extends Controller
{
    /** Self-service: any authenticated user changes their own password. */
    public function __invoke(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [__('Kata sandi saat ini salah.')],
            ]);
        }

        $user->update(['password' => $data['password']]);

        return response()->json(['message' => __('Kata sandi berhasil diubah.')]);
    }
}
