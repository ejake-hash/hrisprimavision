<?php

namespace App\Domains\Leave\Http\Controllers;

use App\Domains\Leave\Models\LeaveRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Team leave calendar (FR-LV-7): approved leave overlapping a date range, plus conflict detection
 * (dates where two or more people are on leave at once).
 */
class LeaveCalendarController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('leave.view_team') || $request->user()->can('leave.approve'), 403);

        $data = $request->validate([
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $requests = LeaveRequest::with(['employee:id,employee_number,full_name', 'leaveType:id,code,name,paid'])
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $data['to'])
            ->whereDate('end_date', '>=', $data['from'])
            ->orderBy('start_date')
            ->get();

        // Per-date headcount on leave → flag conflicts (>= 2 concurrent).
        $conflicts = [];
        for ($d = Carbon::parse($data['from']); $d->lte(Carbon::parse($data['to'])); $d->addDay()) {
            $date = $d->toDateString();
            $count = $requests->filter(fn ($r) => $r->start_date->toDateString() <= $date && $r->end_date->toDateString() >= $date)->count();
            if ($count >= 2) {
                $conflicts[$date] = $count;
            }
        }

        return response()->json([
            'data' => $requests->map(fn (LeaveRequest $r) => [
                'id' => $r->id,
                'employee' => ['id' => $r->employee?->id, 'full_name' => $r->employee?->full_name, 'employee_number' => $r->employee?->employee_number],
                'leave_type' => $r->leaveType?->name,
                'paid' => (bool) $r->leaveType?->paid,
                'start_date' => $r->start_date->toDateString(),
                'end_date' => $r->end_date->toDateString(),
                'days' => $r->days,
            ]),
            'conflicts' => $conflicts,
        ]);
    }
}
