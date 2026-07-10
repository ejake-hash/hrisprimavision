<?php

namespace App\Domains\Core\Http\Controllers;

use App\Domains\Core\Models\JobLevel;
use App\Domains\Core\Models\Position;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Job levels / ranks (org master data). Read: employee.view|master.manage; write: master.manage. */
class JobLevelController extends Controller
{
    private const APPROVAL_ROLES = ['unit_head', 'section_head', 'division_head', 'director'];

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('employee.view') || $request->user()->can('master.manage'), 403);

        return response()->json(['data' => JobLevel::query()->orderByDesc('rank')->orderBy('name')
            ->get(['id', 'name', 'rank', 'approval_role'])]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $level = JobLevel::create($this->validated($request));

        return response()->json(['data' => $level->only('id', 'name', 'rank', 'approval_role')], 201);
    }

    public function update(Request $request, JobLevel $jobLevel): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        $jobLevel->update($this->validated($request));

        return response()->json(['data' => $jobLevel->only('id', 'name', 'rank', 'approval_role')]);
    }

    public function destroy(Request $request, JobLevel $jobLevel): JsonResponse
    {
        abort_unless($request->user()->can('master.manage'), 403);
        abort_if(Position::query()->where('job_level_id', $jobLevel->id)->exists(), 422, 'Level jabatan masih dipakai jabatan.');

        $jobLevel->delete();

        return response()->json(['message' => 'Level jabatan dihapus.']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'rank' => ['nullable', 'integer', 'min:0', 'max:100'],
            'approval_role' => ['nullable', Rule::in(self::APPROVAL_ROLES)],
        ]);
    }
}
