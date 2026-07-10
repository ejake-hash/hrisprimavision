<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Http\Requests\StoreRoleRequest;
use App\Domains\Identity\Http\Requests\UpdateRoleRequest;
use App\Domains\Identity\Support\Permissions;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Per-tenant Role & Access management. Roles are spatie team-scoped (team key = tenant_id);
 * permissions are global. Listing is available to account managers; create/edit/delete
 * require role.manage. Permissions::ROLES seeds the defaults; edits here override per tenant.
 */
class RoleController extends Controller
{
    /** List the tenant's roles with the access each grants (for assignment + management). */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('user.manage') || $request->user()->can('role.manage'), 403);

        $roles = Role::query()
            ->where($this->teamKey(), $request->user()->tenant_id)
            ->with('permissions:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => $this->present($role, $request));

        return response()->json(['data' => $roles]);
    }

    /** The grouped permission catalog with Indonesian labels, for rendering the editor. */
    public function permissions(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('role.manage'), 403);

        $groups = [];
        foreach (Permissions::GROUPS as $key => $group) {
            $groups[] = [
                'key' => $key,
                'label' => $group['label'],
                'items' => collect($group['items'])->map(fn ($label, $name) => ['name' => $name, 'label' => $label])->values(),
            ];
        }

        return response()->json(['data' => $groups]);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $data = $request->validated();

        $role = Role::create([
            'name' => $data['name'],
            'guard_name' => 'web',
            $this->teamKey() => $request->user()->tenant_id,
        ]);
        $role->syncPermissions($data['permissions']);

        return response()->json(['data' => $this->present($role, $request)], 201);
    }

    public function update(UpdateRoleRequest $request, Role $role): JsonResponse
    {
        $this->assertTenantRole($request, $role);

        $newPermissions = $request->validated()['permissions'];
        $this->guardSelfLockout($request, $role, $newPermissions);

        $role->syncPermissions($newPermissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json(['data' => $this->present($role->fresh(), $request)]);
    }

    public function destroy(Request $request, Role $role): JsonResponse
    {
        abort_unless($request->user()->can('role.manage'), 403);
        $this->assertTenantRole($request, $role);

        abort_if(in_array($role->name, Permissions::PROTECTED_ROLES, true), 422, 'Peran ini tidak dapat dihapus.');
        abort_if($this->assignedCount($role, $request->user()->tenant_id) > 0, 422, 'Peran masih dipakai oleh pengguna. Lepas penugasan dulu.');

        $role->delete();

        return response()->json(['message' => 'Peran dihapus.']);
    }

    private function teamKey(): string
    {
        return config('permission.column_names.team_foreign_key', 'tenant_id');
    }

    /** Number of users in this tenant currently assigned the role. */
    private function assignedCount(Role $role, int $tenantId): int
    {
        return DB::table('model_has_roles')
            ->where('role_id', $role->id)
            ->where($this->teamKey(), $tenantId)
            ->count();
    }

    private function assertTenantRole(Request $request, Role $role): void
    {
        abort_unless((int) $role->getAttribute($this->teamKey()) === (int) $request->user()->tenant_id, 404);
    }

    /** Prevent an admin from removing role.manage from their own only role that grants it. */
    private function guardSelfLockout(Request $request, Role $role, array $newPermissions): void
    {
        $actor = $request->user();
        $removingRoleManage = $role->hasPermissionTo('role.manage') && ! in_array('role.manage', $newPermissions, true);

        if ($removingRoleManage && $actor->hasRole($role->name) && ! $actor->is_super_admin) {
            $keepsElsewhere = $actor->roles
                ->reject(fn (Role $r) => $r->name === $role->name)
                ->contains(fn (Role $r) => $r->hasPermissionTo('role.manage'));

            abort_if(! $keepsElsewhere, 422, 'Tidak dapat mencabut "Kelola peran & hak akses" dari peran Anda sendiri.');
        }
    }

    private function present(Role $role, Request $request): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->sort()->values(),
            'protected' => in_array($role->name, Permissions::PROTECTED_ROLES, true),
            'assigned_count' => $this->assignedCount($role, $request->user()->tenant_id),
        ];
    }
}
