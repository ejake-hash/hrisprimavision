<?php

namespace App\Domains\Core\Http\Controllers;

use App\Domains\Core\Models\Unit;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Units (org master data, one level below departments). Read: employee.view|master.manage; write: master.manage. */
class UnitController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('employee.view') || $request->user()->can('master.manage'), 403);

        return response()->json(['data' => Unit::query()->orderBy('name')
            ->get(['id', 'code', 'name', 'department_id'])]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $unit = Unit::create($this->validated($request, null));

        return response()->json(['data' => $unit->only('id', 'code', 'name', 'department_id')], 201);
    }

    public function update(Request $request, Unit $unit): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $unit->update($this->validated($request, $unit->id));

        return response()->json(['data' => $unit->only('id', 'code', 'name', 'department_id')]);
    }

    public function destroy(Request $request, Unit $unit): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $unit->delete();

        return response()->json(['message' => 'Unit dihapus.']);
    }

    private function validated(Request $request, ?int $ignoreId): array
    {
        $tenantId = $request->user()->tenant_id;

        return $request->validate([
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('units', 'code')->where('tenant_id', $tenantId)->whereNull('deleted_at')->ignore($ignoreId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->whereNull('deleted_at')],
        ]);
    }
}
