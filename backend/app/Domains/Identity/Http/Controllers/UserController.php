<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Http\Requests\ResetUserPasswordRequest;
use App\Domains\Identity\Http\Requests\StoreUserRequest;
use App\Domains\Identity\Http\Requests\SyncUserRolesRequest;
use App\Domains\Identity\Http\Requests\UpdateUserRequest;
use App\Domains\Identity\Http\Resources\UserResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Login-account management for a tenant. Unlike the domain models, the users
 * table is NOT under RLS and User has no tenant global scope, so tenant_id is
 * set manually on create and every lookup is guarded against cross-tenant access.
 */
class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()->can('user.manage'), 403);

        $users = User::query()
            ->where('tenant_id', $this->tenantId($request))
            ->with(['roles', 'employee'])
            ->orderBy('name')
            ->get();

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $roles = $data['roles'] ?? null;
        unset($data['roles']);
        $data['tenant_id'] = $this->tenantId($request);

        $user = User::create($data);

        if (! empty($roles)) {
            abort_unless($request->user()->can('role.manage'), 403);
            $user->syncRoles($roles);
        }

        return (new UserResource($user->load(['roles', 'employee'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, User $user): UserResource
    {
        abort_unless($request->user()->can('user.manage'), 403);
        $this->assertSameTenant($request, $user);

        return new UserResource($user->load(['roles', 'employee']));
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $this->assertSameTenant($request, $user);

        $user->update($request->validated());

        return new UserResource($user->load(['roles', 'employee']));
    }

    public function destroy(Request $request, User $user): Response
    {
        abort_unless($request->user()->can('user.manage'), 403);
        $this->assertSameTenant($request, $user);
        abort_if($user->id === $request->user()->id, 422, 'Tidak dapat menghapus akun sendiri.');

        $user->delete();

        return response()->noContent();
    }

    public function syncRoles(SyncUserRolesRequest $request, User $user): UserResource
    {
        $this->assertSameTenant($request, $user);

        $user->syncRoles($request->validated()['roles']);

        return new UserResource($user->load(['roles', 'employee']));
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): JsonResponse
    {
        $this->assertSameTenant($request, $user);

        $user->update(['password' => $request->validated()['password']]);

        return response()->json(['message' => __('Kata sandi berhasil diperbarui.')]);
    }

    /** Account management is a tenant-scoped operation; a super admin must act within a tenant. */
    private function tenantId(Request $request): int
    {
        $tenantId = $request->user()->tenant_id;
        abort_if($tenantId === null, 422, 'Operasi ini memerlukan konteks tenant.');

        return $tenantId;
    }

    /** Guard route-model-bound users against cross-tenant access (no RLS on users). */
    private function assertSameTenant(Request $request, User $user): void
    {
        $actor = $request->user();
        if ($actor->tenant_id === null) {
            return;
        }
        abort_unless($user->tenant_id === $actor->tenant_id, 404);
    }
}
