<?php

namespace App\Domains\Identity\Http\Controllers\Auth;

use App\Domains\Identity\Http\Requests\LoginRequest;
use App\Domains\Identity\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class LoginController
{
    public function __invoke(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages([
                'email' => [__('Account is not active.')],
            ]);
        }

        // Resolve roles/permissions within this tenant's team.
        if ($user->tenant_id !== null) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($user->tenant_id);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $permissions = $user->getAllPermissions()->pluck('name')->values();
        // Super admin (null tenant) gets a wildcard token; everyone else scoped to permissions.
        $abilities = $user->tenant_id === null ? ['*'] : $permissions->all();
        $token = $user->createToken('spa', $abilities)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
            'roles' => $user->getRoleNames()->values(),
            'permissions' => $permissions,
        ]);
    }
}
