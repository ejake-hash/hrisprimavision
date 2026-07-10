<?php

namespace App\Domains\Attendance\Services;

use App\Domains\Attendance\Models\RosterPeriod;
use App\Domains\Attendance\Models\Shift;
use App\Domains\Attendance\Models\ShiftAssignment;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Monthly roster proposals (FR-ATT-8 extension): build a department's draft roster,
 * then move it through submit → approve/reject. Assignments only take effect once the
 * period is approved (ShiftAssignment::scopeEffective).
 */
class RosterPeriodService
{
    public function __construct(private readonly ShiftService $shifts) {}

    /** Find or open the single draft period for a department + month. */
    public function draftFor(int $departmentId, int $year, int $month): RosterPeriod
    {
        return RosterPeriod::firstOrCreate(
            ['department_id' => $departmentId, 'year' => $year, 'month' => $month],
            ['status' => RosterPeriod::DRAFT],
        );
    }

    /**
     * Assign a shift to employees across a date range, clamped to the period's month.
     * Idempotent per (employee, date). Only allowed while the period is editable.
     */
    public function assign(RosterPeriod $period, Shift $shift, array $employeeIds, string $from, string $to): int
    {
        $this->assertEditable($period);

        $dates = array_values(array_filter(
            $this->shifts->dateRange($from, $to),
            fn (string $date) => $this->withinMonth($period, $date),
        ));

        if ($dates === []) {
            throw new RuntimeException('Rentang tanggal di luar bulan periode ini.');
        }

        $count = 0;
        foreach ($employeeIds as $employeeId) {
            foreach ($dates as $date) {
                ShiftAssignment::updateOrCreate(
                    ['employee_id' => $employeeId, 'work_date' => $date],
                    ['shift_id' => $shift->id, 'roster_period_id' => $period->id],
                );
                $count++;
            }
        }

        return $count;
    }

    public function submit(RosterPeriod $period, int $userId): RosterPeriod
    {
        $this->assertEditable($period);

        if ($period->assignments()->count() === 0) {
            throw new RuntimeException('Belum ada jadwal untuk diajukan.');
        }

        $period->update([
            'status' => RosterPeriod::SUBMITTED,
            'submitted_by' => $userId,
            'submitted_at' => now(),
            'note' => null,
            'decided_by' => null,
            'decided_at' => null,
        ]);

        return $period->refresh();
    }

    public function act(RosterPeriod $period, string $decision, int $userId, ?string $note = null): RosterPeriod
    {
        if ($period->status !== RosterPeriod::SUBMITTED) {
            throw new RuntimeException('Pengajuan sudah diproses atau belum diajukan.');
        }

        $period->update([
            'status' => $decision === 'approved' ? RosterPeriod::APPROVED : RosterPeriod::REJECTED,
            'decided_by' => $userId,
            'decided_at' => now(),
            'note' => $note,
        ]);

        return $period->refresh();
    }

    private function assertEditable(RosterPeriod $period): void
    {
        if (! $period->isEditable()) {
            throw new RuntimeException('Periode ini sedang diajukan atau sudah disetujui dan tidak bisa diubah.');
        }
    }

    private function withinMonth(RosterPeriod $period, string $date): bool
    {
        $d = Carbon::parse($date);

        return (int) $d->year === $period->year && (int) $d->month === $period->month;
    }
}
