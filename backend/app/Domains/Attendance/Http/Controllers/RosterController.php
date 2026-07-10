<?php

namespace App\Domains\Attendance\Http\Controllers;

use App\Domains\Attendance\Models\Shift;
use App\Domains\Attendance\Models\ShiftAssignment;
use App\Domains\Attendance\Services\ShiftService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Roster (FR-ATT-8): view and assign the per-employee shift calendar. */
class RosterController extends Controller
{
    public function __construct(private readonly ShiftService $service) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('attendance.view_own') || $user->can('attendance.view_team') || $user->can('attendance.view_any'), 403);

        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $query = ShiftAssignment::with(['shift:id,name,code,start_time,end_time', 'employee:id,employee_number,full_name'])
            ->effective()
            ->whereBetween('work_date', [$data['from'], $data['to']]);

        // Non-team viewers only see their own roster.
        if (! $user->can('attendance.view_team') && ! $user->can('attendance.view_any')) {
            abort_if($user->employee_id === null, 403);
            $query->where('employee_id', $user->employee_id);
        }

        return response()->json(['data' => $query->orderBy('work_date')->get()]);
    }

    public function assign(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('attendance.correct'), 403);

        $data = $request->validate([
            'shift_id' => ['required', 'integer', Rule::exists('shifts', 'id')->where('tenant_id', $request->user()->tenant_id)],
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['integer', Rule::exists('employees', 'id')->where('tenant_id', $request->user()->tenant_id)],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $dates = $this->service->dateRange($data['from'], $data['to']);
        $count = $this->service->assign(Shift::findOrFail($data['shift_id']), $data['employee_ids'], $dates);

        return response()->json(['data' => ['assigned' => $count]], 201);
    }
}
