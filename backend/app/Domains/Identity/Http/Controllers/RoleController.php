<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /** List the tenant's assignable roles and the access (permissions) each one grants. */
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('user.manage'), 403);

        $teamKey = config('permission.column_names.team_foreign_key', 'tenant_id');

        $roles = Role::query()
            ->where($teamKey, $request->user()->tenant_id)
            ->with('permissions')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => [
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->sort()->values(),
            ]);

        return response()->json(['data' => $roles]);
    }
}
