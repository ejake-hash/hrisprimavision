<?php

namespace App\Domains\Core\Http\Controllers;

use App\Domains\Core\Models\Department;
use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Models\CompanyBranch;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Company branches (org master data). Read: employee.view|master.manage; write: master.manage. */
class BranchController extends Controller
{
    private const JKK = ['very_low', 'low', 'medium', 'high', 'very_high'];

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('employee.view') || $request->user()->can('master.manage'), 403);

        return response()->json(['data' => CompanyBranch::query()->orderBy('name')
            ->get(['id', 'name', 'npwp', 'address', 'jkk_risk_group'])]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $branch = CompanyBranch::create($this->validated($request));

        return response()->json(['data' => $branch->only('id', 'name', 'npwp', 'address', 'jkk_risk_group')], 201);
    }

    public function update(Request $request, CompanyBranch $branch): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $branch->update($this->validated($request));

        return response()->json(['data' => $branch->only('id', 'name', 'npwp', 'address', 'jkk_risk_group')]);
    }

    public function destroy(Request $request, CompanyBranch $branch): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $inUse = Department::query()->where('branch_id', $branch->id)->exists()
            || Employee::query()->where('branch_id', $branch->id)->exists();
        abort_if($inUse, 422, 'Cabang masih dipakai departemen/karyawan.');

        $branch->delete();

        return response()->json(['message' => 'Cabang dihapus.']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'jkk_risk_group' => ['nullable', Rule::in(self::JKK)],
        ]);
    }
}
