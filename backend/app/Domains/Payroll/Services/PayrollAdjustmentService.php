<?php

namespace App\Domains\Payroll\Services;

use App\Domains\Payroll\Models\PayrollAdjustment;
use App\Domains\Payroll\Models\PayrollRun;
use RuntimeException;

/**
 * Payroll adjustments — rapel/retro/koreksi (FR-PAY-11). Recorded against a target period; picked up
 * by PayrollCalculator when that run is (re)calculated and finalized on run approval.
 */
class PayrollAdjustmentService
{
    public function record(int $employeeId, int $year, int $month, string $kind, float $amount, string $reason, bool $taxable, ?int $userId): PayrollAdjustment
    {
        if (! in_array($kind, ['earning', 'deduction'], true)) {
            throw new RuntimeException("Jenis penyesuaian tidak dikenal: {$kind}.");
        }
        if ($amount <= 0) {
            throw new RuntimeException('Nominal penyesuaian harus lebih dari 0.');
        }

        $run = PayrollRun::where('period_year', $year)->where('period_month', $month)->where('type', 'regular')->first();
        if ($run && in_array($run->status, ['approved', 'paid', 'locked'], true)) {
            throw new RuntimeException('Periode sudah difinalisasi; buat penyesuaian di periode berikutnya.');
        }

        return PayrollAdjustment::create([
            'employee_id' => $employeeId,
            'period_year' => $year,
            'period_month' => $month,
            'kind' => $kind,
            'taxable' => $taxable,
            'amount' => $amount,
            'reason' => $reason,
            'created_by' => $userId,
            'status' => 'pending',
        ]);
    }

    public function void(PayrollAdjustment $adjustment): PayrollAdjustment
    {
        if ($adjustment->status === 'applied') {
            throw new RuntimeException('Penyesuaian sudah diterapkan, tidak bisa dibatalkan.');
        }
        $adjustment->update(['status' => 'void']);

        return $adjustment->refresh();
    }
}
