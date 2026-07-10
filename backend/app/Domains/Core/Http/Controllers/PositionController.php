<?php

namespace App\Domains\Core\Http\Controllers;

use App\Domains\Core\Models\Employee;
use App\Domains\Core\Models\Position;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Positions / job titles (org master data). Read: employee.view|master.manage; write: master.manage. */
class PositionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('employee.view') || $request->user()->can('master.manage'), 403);

        return response()->json(['data' => Position::query()->orderBy('title')
            ->get(['id', 'title', 'department_id', 'job_level_id'])]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $position = Position::create($this->validated($request));

        return response()->json(['data' => $position->only('id', 'title', 'department_id', 'job_level_id')], 201);
    }

    public function update(Request $request, Position $position): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $position->update($this->validated($request));

        return response()->json(['data' => $position->only('id', 'title', 'department_id', 'job_level_id')]);
    }

    public function destroy(Request $request, Position $position): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        abort_if(Employee::query()->where('position_id', $position->id)->exists(), 422, 'Jabatan masih dipakai karyawan.');

        $position->delete();

        return response()->json(['message' => 'Jabatan dihapus.']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->whereNull('deleted_at')],
            'job_level_id' => ['nullable', 'integer', Rule::exists('job_levels', 'id')->whereNull('deleted_at')],
        ]);
    }
}
