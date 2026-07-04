<?php

namespace App\Domains\Attendance\Services;

use App\Domains\Attendance\Models\Shift;
use App\Domains\Attendance\Models\ShiftAssignment;
use Illuminate\Support\Carbon;

/** Roster assignment (FR-ATT-8): assign a shift to employees across a set of dates (idempotent). */
class ShiftService
{
    /**
     * Assign $shift to every (employee, date) pair. Re-assigning a date overwrites the prior shift
     * (unique employee+date). Returns the number of assignment rows written.
     */
    public function assign(Shift $shift, array $employeeIds, array $dates): int
    {
        $count = 0;
        foreach ($employeeIds as $employeeId) {
            foreach ($dates as $date) {
                ShiftAssignment::updateOrCreate(
                    ['employee_id' => $employeeId, 'work_date' => $date],
                    ['shift_id' => $shift->id],
                );
                $count++;
            }
        }

        return $count;
    }

    /** Expand an inclusive date range into an array of Y-m-d strings. */
    public function dateRange(string $from, string $to): array
    {
        $dates = [];
        for ($d = Carbon::parse($from); $d->lte(Carbon::parse($to)); $d->addDay()) {
            $dates[] = $d->toDateString();
        }

        return $dates;
    }
}
