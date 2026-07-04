<?php

namespace App\Domains\Performance\Http\Controllers;

use App\Domains\Performance\Models\Goal;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Goals (OKR/KPI). Employees manage their own; performance.manage covers the whole tenant. */
class GoalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('performance.view'), 403);
        $user = $request->user();

        $query = Goal::with(['employee:id,employee_number,full_name', 'cycle:id,name']);
        if (! $user->can('performance.manage') && ! $user->can('performance.review')) {
            abort_if($user->employee_id === null, 403);
            $query->where('employee_id', $user->employee_id);
        } elseif ($employeeId = $request->query('employee_id')) {
            $query->where('employee_id', $employeeId);
        }
        if ($cycleId = $request->query('cycle_id')) {
            $query->where('cycle_id', $cycleId);
        }

        return response()->json(['data' => $query->orderByDesc('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('performance.view'), 403);
        $user = $request->user();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', Rule::in(['okr', 'kpi'])],
            'target' => ['nullable', 'numeric'],
            'cycle_id' => ['nullable', 'integer', Rule::exists('review_cycles', 'id')->where('tenant_id', $user->tenant_id)],
            'parent_goal_id' => ['nullable', 'integer', Rule::exists('goals', 'id')->where('tenant_id', $user->tenant_id)],
            'employee_id' => ['nullable', 'integer'],
        ]);

        $employeeId = ($data['employee_id'] ?? null) && $user->can('performance.manage')
            ? $data['employee_id']
            : $user->employee_id;
        abort_if($employeeId === null, 422, 'Akun tidak tertaut ke data karyawan.');

        $goal = Goal::create([
            'employee_id' => $employeeId,
            'title' => $data['title'],
            'type' => $data['type'] ?? 'okr',
            'target' => $data['target'] ?? null,
            'cycle_id' => $data['cycle_id'] ?? null,
            'parent_goal_id' => $data['parent_goal_id'] ?? null,
        ]);

        return response()->json(['data' => $goal], 201);
    }

    public function update(Request $request, Goal $goal): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('performance.manage') || $goal->employee_id === $user->employee_id, 403);

        $data = $request->validate([
            'progress' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'status' => ['sometimes', Rule::in(['active', 'done', 'dropped'])],
            'title' => ['sometimes', 'string', 'max:255'],
        ]);
        $goal->update($data);

        return response()->json(['data' => $goal->refresh()]);
    }
}
