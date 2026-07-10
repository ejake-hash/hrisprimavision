<?php

namespace App\Domains\Attendance\Http\Controllers;

use App\Domains\Attendance\Models\Shift;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Shift patterns (FR-ATT-8). Managed by attendance.correct (HR/admin). */
class ShiftController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('attendance.view_own') || $request->user()->can('attendance.view_team') || $request->user()->can('attendance.view_any'), 403);

        $query = Shift::with('department:id,name')->orderBy('start_time');

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->query('department_id'));
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('attendance.correct'), 403);

        return response()->json(['data' => Shift::create($this->validated($request))], 201);
    }

    public function update(Request $request, Shift $shift): JsonResponse
    {
        abort_unless($request->user()->can('attendance.correct'), 403);
        $shift->update($this->validated($request, true));

        return response()->json(['data' => $shift->refresh()]);
    }

    public function destroy(Request $request, Shift $shift): JsonResponse
    {
        abort_unless($request->user()->can('attendance.correct'), 403);
        $shift->delete();

        return response()->json(status: 204);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'name' => [$partial ? 'sometimes' : 'required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:16'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('tenant_id', $request->user()->tenant_id)],
            'start_time' => [$partial ? 'sometimes' : 'required', 'date_format:H:i'],
            'end_time' => [$partial ? 'sometimes' : 'required', 'date_format:H:i'],
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:480'],
            'is_night' => ['boolean'],
            'active' => ['boolean'],
        ]);
    }
}
