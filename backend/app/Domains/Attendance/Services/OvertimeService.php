<?php

namespace App\Domains\Attendance\Services;

use App\Domains\Attendance\Models\OvertimeRequest;
use RuntimeException;

/**
 * Overtime workflow + pay-weighting per PP 35/2021 (§6.7).
 *  - Workday: hour-1 ×1.5, hour-2+ ×2 (max 4 hours/day).
 *  - Holiday/rest day (5-day week): hours 1–8 ×2, hour 9 ×3, hour 10+ ×4.
 * The resulting `multiplier_units` are pay-weighted hours; payroll pays upah/173 × units.
 */
class OvertimeService
{
    private const MAX_WORKDAY_HOURS = 4;

    /** Pay-weighted hour-equivalent for the given overtime hours. */
    public function multiplierUnits(float $hours, bool $holiday): float
    {
        if (! $holiday) {
            return 1.5 * min($hours, 1) + 2 * max($hours - 1, 0);
        }

        // Holiday, 5-day work week.
        $units = 2 * min($hours, 8);
        if ($hours > 8) {
            $units += 3 * min($hours - 8, 1);
        }
        if ($hours > 9) {
            $units += 4 * ($hours - 9);
        }

        return $units;
    }

    public function request(int $employeeId, string $date, float $hours, bool $holiday, ?string $reason): OvertimeRequest
    {
        if ($hours <= 0) {
            throw new RuntimeException('Jam lembur harus lebih dari 0.');
        }
        if (! $holiday && $hours > self::MAX_WORKDAY_HOURS) {
            throw new RuntimeException('Lembur hari kerja maksimal 4 jam/hari (PP 35/2021).');
        }

        return OvertimeRequest::create([
            'employee_id' => $employeeId,
            'work_date' => $date,
            'hours' => $hours,
            'multiplier_units' => $this->multiplierUnits($hours, $holiday),
            'holiday' => $holiday,
            'reason' => $reason,
            'status' => 'pending',
        ]);
    }

    public function act(OvertimeRequest $request, string $decision, int $userId): OvertimeRequest
    {
        if ($request->status !== 'pending') {
            throw new RuntimeException("Lembur berstatus {$request->status}, tidak bisa diproses.");
        }
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new RuntimeException('Keputusan harus approved atau rejected.');
        }

        $request->update(['status' => $decision, 'acted_by' => $userId, 'acted_at' => now()]);

        return $request->refresh();
    }
}
