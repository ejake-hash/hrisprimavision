<?php

namespace App\Domains\Attendance\Http\Controllers;

use App\Domains\Attendance\Http\Resources\AttendanceRecordResource;
use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Attendance\Services\AttendanceService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance) {}

    public function clockIn(Request $request): AttendanceRecordResource
    {
        $mode = $request->validate(['work_mode' => ['nullable', 'in:office,wfh,remote']])['work_mode'] ?? 'office';

        return $this->clock($request, fn (int $empId) => $this->attendance->clockIn($empId, null, $mode));
    }

    public function clockOut(Request $request): AttendanceRecordResource
    {
        return $this->clock($request, fn (int $empId) => $this->attendance->clockOut($empId));
    }

    public function mark(Request $request): AttendanceRecordResource
    {
        abort_unless($request->user()->can('attendance.correct'), 403);

        $data = $request->validate([
            'employee_id' => ['required', 'integer'],
            'work_date' => ['required', 'date'],
            'status' => ['required', 'string', 'max:24'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $record = $this->attendance->mark(
                (int) $data['employee_id'],
                $data['work_date'],
                $data['status'],
                $data['note'] ?? null,
            );
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return new AttendanceRecordResource($record);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $query = AttendanceRecord::with('employee:id,employee_number,full_name');

        if ($user->can('attendance.view_any') || $user->can('attendance.view_team')) {
            if ($employeeId = $request->query('employee_id')) {
                $query->where('employee_id', $employeeId);
            }
        } else {
            abort_if($user->employee_id === null, 403);
            $query->where('employee_id', $user->employee_id);
        }

        if ($month = $request->query('month')) {
            $query->whereRaw("to_char(work_date, 'YYYY-MM') = ?", [$month]);
        }

        return AttendanceRecordResource::collection($query->orderByDesc('work_date')->paginate(31));
    }

    private function clock(Request $request, callable $fn): AttendanceRecordResource
    {
        $user = $request->user();
        abort_unless($user->can('attendance.clock'), 403);
        abort_if($user->employee_id === null, 422, 'Akun tidak tertaut ke data karyawan.');

        try {
            $record = $fn($user->employee_id);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return new AttendanceRecordResource($record);
    }
}
