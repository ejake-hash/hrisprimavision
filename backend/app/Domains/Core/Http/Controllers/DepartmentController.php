<?php

namespace App\Domains\Core\Http\Controllers;

use App\Domains\Core\Models\Department;
use App\Domains\Core\Models\Employee;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Departments (org master data, self-nesting via parent_id). Read: employee.view|master.manage; write: master.manage. */
class DepartmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('employee.view') || $request->user()->can('master.manage'), 403);

        return response()->json(['data' => Department::query()->orderBy('name')
            ->get(['id', 'code', 'name', 'parent_id', 'branch_id'])]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $department = Department::create($this->validated($request, null));

        return response()->json(['data' => $department->only('id', 'code', 'name', 'parent_id', 'branch_id')], 201);
    }

    public function update(Request $request, Department $department): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $data = $this->validated($request, $department->id);
        abort_if(($data['parent_id'] ?? null) === $department->id, 422, 'Departemen tidak boleh menjadi induk dirinya sendiri.');
        $department->update($data);

        return response()->json(['data' => $department->only('id', 'code', 'name', 'parent_id', 'branch_id')]);
    }

    public function destroy(Request $request, Department $department): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $inUse = Employee::query()->where('department_id', $department->id)->exists()
            || Department::query()->where('parent_id', $department->id)->exists();
        abort_if($inUse, 422, 'Departemen masih dipakai karyawan/sub-departemen.');

        $department->delete();

        return response()->json(['message' => 'Departemen dihapus.']);
    }

    private function validated(Request $request, ?int $ignoreId): array
    {
        $tenantId = $request->user()->tenant_id;

        return $request->validate([
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('departments', 'code')->where('tenant_id', $tenantId)->whereNull('deleted_at')->ignore($ignoreId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'branch_id' => ['nullable', 'integer', Rule::exists('company_branches', 'id')->whereNull('deleted_at')],
        ]);
    }
}
