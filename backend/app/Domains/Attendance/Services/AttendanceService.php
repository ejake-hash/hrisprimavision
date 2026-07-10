<?php

namespace App\Domains\Attendance\Services;

use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Attendance\Models\ShiftAssignment;
use App\Domains\Tenancy\Support\Settings;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Attendance clock-in/out (FR-ATT-1). Lateness is judged against the employee's
 * rostered shift for the day when one exists (shift-aware); otherwise it falls
 * back to a configurable default start. A configurable grace period forgives
 * minor lateness. `work_minutes`/`late_minutes` feed the payroll timesheet basis.
 *
 * Configurable via tenant settings (config/tenant-settings.php defaults):
 *   attendance.shift_aware, attendance.default_start, attendance.grace_minutes.
 * With the defaults (shift_aware, 08:00, grace 0) and no roster, behaviour is
 * identical to the previous fixed-08:00 logic.
 */
class AttendanceService
{
    public function __construct(private readonly Settings $settings) {}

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

        $late = $this->lateMinutes($employeeId, $date, $at);

        $record->update([
            'clock_in' => $at,
            'status' => $late > 0 ? 'late' : 'present',
            'late_minutes' => $late,
            'work_mode' => in_array($workMode, ['office', 'wfh', 'remote'], true) ? $workMode : 'office',
        ]);

        return $record->refresh();
    }

    /**
     * HR correction (FR-ATT, attendance.correct): set a day's status manually —
     * e.g. mark ALPA / IZIN / SAKIT / DINAS_LUAR. The status must be in the
     * tenant-configurable allowed list (config: attendance.statuses).
     */
    public function mark(int $employeeId, string $date, string $status, ?string $note = null): AttendanceRecord
    {
        $allowed = (array) $this->settings->get('attendance.statuses');

        if (! in_array($status, $allowed, true)) {
            throw new RuntimeException("Status absensi tidak valid: {$status}");
        }

        $attributes = ['status' => $status];
        if ($note !== null) {
            $attributes['note'] = $note;
        }

        $record = AttendanceRecord::updateOrCreate(
            ['employee_id' => $employeeId, 'work_date' => $date],
            $attributes,
        );

        return $record->refresh();
    }

    public function clockOut(int $employeeId, ?Carbon $at = null): AttendanceRecord
    {
        $at = $at ? $at->copy() : Carbon::now();

        $record = $this->openRecordFor($employeeId, $at);

        if ($record === null) {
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

    /**
     * Minutes late for a clock-in, relative to the day's scheduled start plus the
     * tenant grace period. Returns 0 when on time or within grace.
     */
    private function lateMinutes(int $employeeId, string $date, Carbon $at): int
    {
        $start = $this->expectedStart($employeeId, $date, $at);
        $grace = (int) $this->settings->get('attendance.grace_minutes');
        $threshold = $start->copy()->addMinutes($grace);

        return $at->greaterThan($threshold) ? (int) $start->diffInMinutes($at) : 0;
    }

    /** The scheduled clock-in datetime for an employee on a date. */
    private function expectedStart(int $employeeId, string $date, Carbon $at): Carbon
    {
        $startTime = $this->settings->get('attendance.default_start', '08:00');

        if ($this->settings->get('attendance.shift_aware')) {
            $assignment = ShiftAssignment::with('shift')
                ->effective()
                ->where('employee_id', $employeeId)
                ->where('work_date', $date)
                ->first();

            if ($assignment?->shift !== null) {
                $startTime = $assignment->shift->start_time;
            }
        }

        return $at->copy()->setTimeFromTimeString($startTime);
    }

    /**
     * Find the open record to clock out. Prefers today's record; falls back to an
     * unclosed clock-in from the previous day so a night shift crossing midnight
     * can be closed the next morning.
     */
    private function openRecordFor(int $employeeId, Carbon $at): ?AttendanceRecord
    {
        $today = AttendanceRecord::where('employee_id', $employeeId)
            ->where('work_date', $at->toDateString())
            ->first();

        if ($today !== null && $today->clock_in !== null) {
            return $today;
        }

        return AttendanceRecord::where('employee_id', $employeeId)
            ->where('work_date', $at->copy()->subDay()->toDateString())
            ->whereNotNull('clock_in')
            ->whereNull('clock_out')
            ->first();
    }
}
