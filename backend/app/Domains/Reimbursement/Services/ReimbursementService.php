<?php

namespace App\Domains\Reimbursement\Services;

use App\Domains\Reimbursement\Models\ReimbursementCategory;
use App\Domains\Reimbursement\Models\ReimbursementRequest;
use RuntimeException;

/**
 * Reimbursement workflow (FR-RB): submit → approve/reject → pay. A payroll-routed approved claim
 * (pay_via_payroll) is disbursed by the payroll run (FR-RB-4, marked paid on run approval);
 * otherwise `markPaid()` records a separate disbursement.
 */
class ReimbursementService
{
    public function request(int $employeeId, ReimbursementCategory $category, string $date, float $amount, ?string $description, bool $payViaPayroll, ?string $receiptPath): ReimbursementRequest
    {
        if ($amount <= 0) {
            throw new RuntimeException('Nominal klaim harus lebih dari 0.');
        }
        if ($category->max_amount !== null && $amount > (float) $category->max_amount) {
            throw new RuntimeException("Nominal melebihi batas kategori (maks {$category->max_amount}).");
        }

        return ReimbursementRequest::create([
            'employee_id' => $employeeId,
            'reimbursement_category_id' => $category->id,
            'expense_date' => $date,
            'amount' => $amount,
            'description' => $description,
            'receipt_path' => $receiptPath,
            'pay_via_payroll' => $payViaPayroll,
            'status' => 'pending',
        ]);
    }

    public function approve(ReimbursementRequest $request, int $userId, ?string $note = null): ReimbursementRequest
    {
        $this->guardPending($request);
        $request->update(['status' => 'approved', 'acted_by' => $userId, 'acted_at' => now(), 'decision_note' => $note]);

        return $request->refresh();
    }

    public function reject(ReimbursementRequest $request, int $userId, ?string $note = null): ReimbursementRequest
    {
        $this->guardPending($request);
        $request->update(['status' => 'rejected', 'acted_by' => $userId, 'acted_at' => now(), 'decision_note' => $note]);

        return $request->refresh();
    }

    /** Record a separate (non-payroll) disbursement of an approved claim. */
    public function markPaid(ReimbursementRequest $request): ReimbursementRequest
    {
        if ($request->status !== 'approved') {
            throw new RuntimeException("Klaim berstatus {$request->status}, hanya yang approved bisa dibayar.");
        }
        $request->update(['status' => 'paid', 'paid_at' => now()]);

        return $request->refresh();
    }

    private function guardPending(ReimbursementRequest $request): void
    {
        if ($request->status !== 'pending') {
            throw new RuntimeException("Klaim berstatus {$request->status}, tidak bisa diproses.");
        }
    }
}
