<?php

namespace App\Domains\Leave\Services;

use App\Domains\Leave\Models\LeaveBalance;
use App\Domains\Leave\Models\LeaveRequest;
use App\Domains\Leave\Models\LeaveType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Leave workflow (FR-LV-2..4). Paid leave types are balance-bound: a request places a `pending`
 * hold; approval converts it to `taken`; a rejection/cancellation releases it. Unpaid types carry
 * no balance and feed the payroll unpaid-day deduction (FR-LV-6) instead.
 */
class LeaveService
{
    /** Inclusive working-day count (weekends excluded; public holidays are a later layer). */
    public function workingDays(string|Carbon $start, string|Carbon $end): int
    {
        $d = CarbonImmutable::parse($start);
        $last = CarbonImmutable::parse($end);
        $days = 0;

        while ($d <= $last) {
            if (! $d->isWeekend()) {
                $days++;
            }
            $d = $d->addDay();
        }

        return $days;
    }

    /** Get-or-create the balance row for a paid, quota-bound leave type. */
    public function balanceFor(int $employeeId, LeaveType $type, int $year): LeaveBalance
    {
        return LeaveBalance::firstOrCreate(
            ['employee_id' => $employeeId, 'leave_type_id' => $type->id, 'year' => $year],
            ['entitled' => $type->default_quota_days, 'taken' => 0, 'pending' => 0],
        );
    }

    public function request(int $employeeId, LeaveType $type, string $start, string $end, ?string $reason): LeaveRequest
    {
        $days = $this->workingDays($start, $end);
        if ($days < 1) {
            throw new RuntimeException('Rentang cuti tidak memuat hari kerja.');
        }

        return DB::transaction(function () use ($employeeId, $type, $start, $end, $reason, $days) {
            if ($type->paid) {
                $balance = $this->balanceFor($employeeId, $type, CarbonImmutable::parse($start)->year);
                if ($balance->available() < $days) {
                    throw new RuntimeException("Saldo cuti tidak cukup (tersisa {$balance->available()} hari, diminta {$days}).");
                }
                $balance->increment('pending', $days);
            }

            return LeaveRequest::create([
                'employee_id' => $employeeId,
                'leave_type_id' => $type->id,
                'start_date' => $start,
                'end_date' => $end,
                'days' => $days,
                'reason' => $reason,
                'status' => 'pending',
            ]);
        });
    }

    public function approve(LeaveRequest $request, int $userId, ?string $note = null): LeaveRequest
    {
        $this->guardPending($request);

        DB::transaction(function () use ($request, $userId, $note) {
            $type = $request->leaveType;
            if ($type->paid) {
                $balance = $this->balanceFor($request->employee_id, $type, $request->start_date->year);
                $balance->decrement('pending', (float) $request->days);
                $balance->increment('taken', (float) $request->days);
            }

            $request->update(['status' => 'approved', 'acted_by' => $userId, 'acted_at' => now(), 'decision_note' => $note]);
        });

        return $request->refresh();
    }

    public function reject(LeaveRequest $request, int $userId, ?string $note = null): LeaveRequest
    {
        $this->guardPending($request);

        DB::transaction(function () use ($request, $userId, $note) {
            $this->releasePending($request);
            $request->update(['status' => 'rejected', 'acted_by' => $userId, 'acted_at' => now(), 'decision_note' => $note]);
        });

        return $request->refresh();
    }

    /** Cancel a pending or approved request, returning the days to the balance. */
    public function cancel(LeaveRequest $request, int $userId): LeaveRequest
    {
        if (! in_array($request->status, ['pending', 'approved'], true)) {
            throw new RuntimeException('Hanya cuti pending/disetujui yang bisa dibatalkan.');
        }

        DB::transaction(function () use ($request, $userId) {
            $type = $request->leaveType;
            if ($type->paid) {
                $balance = $this->balanceFor($request->employee_id, $type, $request->start_date->year);
                if ($request->status === 'pending') {
                    $balance->decrement('pending', (float) $request->days);
                } else {
                    $balance->decrement('taken', (float) $request->days);
                }
            }

            $request->update(['status' => 'cancelled', 'acted_by' => $userId, 'acted_at' => now()]);
        });

        return $request->refresh();
    }

    private function guardPending(LeaveRequest $request): void
    {
        if ($request->status !== 'pending') {
            throw new RuntimeException("Cuti berstatus {$request->status}, tidak bisa diproses.");
        }
    }

    private function releasePending(LeaveRequest $request): void
    {
        if ($request->leaveType->paid) {
            $this->balanceFor($request->employee_id, $request->leaveType, $request->start_date->year)
                ->decrement('pending', (float) $request->days);
        }
    }
}
