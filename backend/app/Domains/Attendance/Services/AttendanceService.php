<?php

namespace App\Domains\Attendance\Services;

use App\Domains\Attendance\Models\AttendanceRecord;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Attendance clock-in/out (FR-ATT-1). MVP uses a fixed standard start time; per-schedule config is
 * a later layer. `work_minutes`/`late_minutes` feed the payroll timesheet basis.
 */
class AttendanceService
{
    /** Standard work start (late is measured against this). */
    private const START = '08:00';

    public function clockIn(int $employeeId, ?Carbon $at = null, string $workMode = 'office'): AttendanceRecord
    {
        $at = $at ? $at->copy() : Carbon::now();
        $date = $at->toDateString();

        $record = AttendanceRecord::firstOrCreate(
            ['employee_id' => $employeeId, 'work_date' => $date],
            ['status' => 'present'],
        );

        if ($record->clock_in !== null) {
            throw new RuntimeException('Sudah melakukan clock-in hari ini.');
        }

        $start = $at->copy()->setTimeFromTimeString(self::START); // 08:00 same day, same tz
        $late = $at->greaterThan($start) ? (int) $start->diffInMinutes($at) : 0;

        $record->update([
            'clock_in' => $at,
            'status' => $late > 0 ? 'late' : 'present',
            'late_minutes' => $late,
            'work_mode' => in_array($workMode, ['office', 'wfh', 'remote'], true) ? $workMode : 'office',
        ]);

        return $record->refresh();
    }

    public function clockOut(int $employeeId, ?Carbon $at = null): AttendanceRecord
    {
        $at = $at ? $at->copy() : Carbon::now();
        $date = $at->toDateString();

        $record = AttendanceRecord::where('employee_id', $employeeId)->where('work_date', $date)->first();

        if ($record === null || $record->clock_in === null) {
            throw new RuntimeException('Belum melakukan clock-in hari ini.');
        }
        if ($record->clock_out !== null) {
            throw new RuntimeException('Sudah melakukan clock-out hari ini.');
        }

        $record->update([
            'clock_out' => $at,
            'work_minutes' => (int) $record->clock_in->diffInMinutes($at),
        ]);

        return $record->refresh();
    }
}
