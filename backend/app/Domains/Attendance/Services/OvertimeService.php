<?php

namespace App\Domains\Attendance\Services;

use App\Domains\Attendance\Models\OvertimeRequest;
use App\Domains\Tenancy\Support\Settings;
use RuntimeException;

/**
 * Overtime workflow + pay-weighting. Configurable per tenant (config/tenant-settings.php):
 *  - overtime.unit: 'hours' (legacy) or 'minutes' for time-based entry.
 *  - overtime.loyalty_deduction_minutes: minutes shaved off each entry before pay.
 *  - overtime.hours_divisor: monthly-wage → hourly-base divisor (statutory 173).
 *  - overtime.max_workday_hours: PP35 workday cap (null = no cap).
 *  - overtime.categories: code → [basis, rate?, taxable, label].
 *
 * Default is one PP 35/2021 category "LEMBUR" (basis pp35): workday hour-1 ×1.5,
 * hour-2+ ×2 (max 4h/day); holiday/rest day 1–8 ×2, 9 ×3, 10+ ×4. Payroll pays
 * upah/divisor × multiplier_units. Other bases pay per net minute/hour/day.
 */
class OvertimeService
{
    private const DEFAULT_CATEGORY = 'LEMBUR';

    public function __construct(private readonly Settings $settings) {}

    /** Pay-weighted hour-equivalent for the given overtime hours (PP 35/2021). */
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

    /**
     * Create an overtime request. $amount is interpreted by the category basis:
     * for time bases (pp35/per_minute/per_hour) it is time in the tenant's
     * configured unit (hours or minutes), from which the loyalty deduction is
     * subtracted; for count bases (per_day/leave_credit) it is a day-count.
     */
    public function request(int $employeeId, string $date, float $amount, bool $holiday, ?string $reason, string $category = self::DEFAULT_CATEGORY): OvertimeRequest
    {
        if ($amount <= 0) {
            throw new RuntimeException('Nilai lembur harus lebih dari 0.');
        }

        $basis = $this->category($category)['basis'];

        $attributes = [
            'employee_id' => $employeeId,
            'work_date' => $date,
            'holiday' => $holiday,
            'category' => $category,
            'reason' => $reason,
            'status' => 'pending',
            'hours' => null,
            'minutes' => null,
            'quantity' => null,
            'multiplier_units' => 0,
        ];

        if ($this->isTimeBasis($basis)) {
            $rawMinutes = $this->toMinutes($amount);
            $loyalty = (int) $this->settings->get('overtime.loyalty_deduction_minutes');
            $netMinutes = max(0, $rawMinutes - $loyalty);
            $hours = $netMinutes / 60;

            if ($basis === 'pp35' && ! $holiday) {
                $cap = $this->settings->get('overtime.max_workday_hours');
                if ($cap !== null && $hours > (float) $cap) {
                    throw new RuntimeException("Lembur hari kerja maksimal {$cap} jam/hari (PP 35/2021).");
                }
            }

            $attributes['minutes'] = $rawMinutes;
            // Fully absorbed by the loyalty deduction → net zero (hours stays null to
            // satisfy the hours>0 check); the entry is still recorded, paying nothing.
            $attributes['hours'] = $netMinutes > 0 ? round($hours, 2) : null;
            $attributes['multiplier_units'] = $basis === 'pp35' ? $this->multiplierUnits($hours, $holiday) : 0;
        } else {
            // Count-based category (per_day / leave_credit): amount = number of days.
            $attributes['quantity'] = $amount;
        }

        return OvertimeRequest::create($attributes);
    }

    /** Cash payout for an approved request, given the employee's hourly & daily rates. */
    public function payFor(OvertimeRequest $request, float $hourlyRate, float $dailyRate): float
    {
        $cat = $this->category($request->category ?: self::DEFAULT_CATEGORY);
        $rate = $cat['rate'] ?? null;
        $hours = (float) ($request->hours ?? 0);

        return match ($cat['basis']) {
            'pp35' => $hourlyRate * (float) $request->multiplier_units,
            'per_hour' => $hours * (float) ($rate ?? $hourlyRate),
            // round(hours×60) recovers the exact net minutes (hours is stored to 2dp).
            'per_minute' => round($hours * 60) * (float) ($rate ?? 0),
            'per_day' => (float) ($request->quantity ?? 0) * (float) ($rate ?? $dailyRate),
            default => 0.0, // leave_credit / unknown: no cash
        };
    }

    /** Whether payouts for this request's category are taxable (default true). */
    public function isTaxable(OvertimeRequest $request): bool
    {
        return (bool) ($this->category($request->category ?: self::DEFAULT_CATEGORY)['taxable'] ?? true);
    }

    /** Resolve one category's config, falling back to the legacy PP35 LEMBUR. */
    public function category(string $code): array
    {
        $categories = (array) $this->settings->get('overtime.categories');

        return $categories[$code]
            ?? $categories[self::DEFAULT_CATEGORY]
            ?? ['basis' => 'pp35', 'taxable' => true, 'label' => 'Lembur'];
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

    private function isTimeBasis(string $basis): bool
    {
        return in_array($basis, ['pp35', 'per_minute', 'per_hour'], true);
    }

    /** Convert a time amount in the tenant's configured unit to minutes. */
    private function toMinutes(float $amount): int
    {
        return $this->settings->get('overtime.unit') === 'minutes'
            ? (int) round($amount)
            : (int) round($amount * 60);
    }
}
