<?php

namespace App\Domains\Payroll\Services;

use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Models\PayrollApproval;
use App\Domains\Payroll\Models\Payslip;
use App\Domains\Payroll\Models\PayrollRun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Orchestrates a payroll run for the current tenant: idempotent per (period, type), transactional,
 * and safe to re-calculate while still in draft. Totals are denormalized onto the run.
 * Must be invoked inside an established tenant context (RLS + BelongsToTenant fill tenant_id).
 */
class PayrollRunService
{
    /** Statuses that are finalized and must not be recalculated. */
    private const LOCKED = ['approved', 'paid', 'locked'];

    public function __construct(private readonly PayrollCalculator $calculator) {}

    /** Get-or-create the run for a period without calculating (draft). */
    public function open(int $year, int $month, string $type = 'regular', ?string $payDate = null): PayrollRun
    {
        return PayrollRun::firstOrCreate(
            ['period_year' => $year, 'period_month' => $month, 'type' => $type],
            ['status' => 'draft', 'pay_date' => $payDate],
        );
    }

    /** Calculate (or recalculate) every active employee's payslip for the period. Idempotent. */
    public function calculate(int $year, int $month, string $type = 'regular', ?string $payDate = null): PayrollRun
    {
        $run = $this->open($year, $month, $type, $payDate);

        if (in_array($run->status, self::LOCKED, true)) {
            throw new RuntimeException("Payroll run {$year}-{$month} ({$type}) is {$run->status} and cannot be recalculated.");
        }

        $run->update(['status' => 'calculating']);

        try {
            DB::transaction(function () use ($run) {
                // Recalc is idempotent: clear prior results for this run first.
                Payslip::where('payroll_run_id', $run->id)->each(function (Payslip $p) {
                    $p->lines()->delete();
                    $p->delete();
                });

                $totals = [
                    'gross' => 0.0, 'deductions' => 0.0, 'bpjs_employee' => 0.0,
                    'bpjs_company' => 0.0, 'pph21' => 0.0, 'net' => 0.0, 'count' => 0,
                ];

                Employee::where('status', 'active')
                    ->where(fn ($q) => $q->whereNull('resign_date')->orWhereDate('resign_date', '>=', $run->periodStart()))
                    ->orderBy('id')
                    ->chunkById(200, function ($employees) use ($run, &$totals) {
                        foreach ($employees as $employee) {
                            $result = $this->calculator->calculate($employee, $run);
                            $this->persistPayslip($run, $employee, $result);

                            $totals['gross'] += $result['gross'];
                            $totals['deductions'] += $result['other_deductions'] + $result['bpjs_employee'] + $result['pph21'];
                            $totals['bpjs_employee'] += $result['bpjs_employee'];
                            $totals['bpjs_company'] += $result['bpjs_company'];
                            $totals['pph21'] += $result['pph21'];
                            $totals['net'] += $result['net'];
                            $totals['count']++;
                        }
                    });

                $run->update([
                    'status' => 'calculated',
                    'calculated_at' => now(),
                    'total_gross' => $totals['gross'],
                    'total_deductions' => $totals['deductions'],
                    'total_bpjs_employee' => $totals['bpjs_employee'],
                    'total_bpjs_company' => $totals['bpjs_company'],
                    'total_pph21' => $totals['pph21'],
                    'total_net' => $totals['net'],
                    'employee_count' => $totals['count'],
                ]);

                $this->seedApprovalChain($run);
            });
        } catch (\Throwable $e) {
            $run->update(['status' => 'failed']);
            throw $e;
        }

        return $run->refresh();
    }

    /**
     * Approve a calculated run and settle the loan installments it charged: decrement each loan's
     * remaining balance by the amount actually deducted on the payslips. Done once, at approval,
     * so recalculation stays idempotent.
     */
    public function approve(PayrollRun $run, int $approvedBy): PayrollRun
    {
        if ($run->status !== 'calculated') {
            throw new RuntimeException('Only a calculated run can be approved.');
        }

        DB::transaction(function () use ($run, $approvedBy) {
            $installments = \App\Domains\Payroll\Models\PayslipLine::query()
                ->whereIn('payslip_id', $run->payslips()->select('id'))
                ->where('code', 'LOAN')
                ->get();

            foreach ($installments as $line) {
                $loanId = $line->meta['loan_id'] ?? null;
                if (! $loanId) {
                    continue;
                }
                $loan = \App\Domains\Payroll\Models\EmployeeLoan::find($loanId);
                if (! $loan) {
                    continue;
                }
                $loan->remaining_balance = max(0, (float) $loan->remaining_balance - (float) $line->amount);
                $loan->installments_paid = $loan->installments_paid + 1;
                if ($loan->remaining_balance <= 0) {
                    $loan->status = 'settled';
                }
                $loan->save();
            }

            // Mark payroll-routed reimbursements disbursed (FR-RB-4).
            $reimbIds = \App\Domains\Payroll\Models\PayslipLine::query()
                ->whereIn('payslip_id', $run->payslips()->select('id'))
                ->where('code', 'REIMBURSEMENT')
                ->get()
                ->map(fn ($l) => $l->meta['reimbursement_id'] ?? null)
                ->filter()
                ->all();
            if ($reimbIds !== []) {
                \App\Domains\Reimbursement\Models\ReimbursementRequest::whereIn('id', $reimbIds)
                    ->where('status', 'approved')
                    ->update(['status' => 'paid', 'paid_at' => now()]);
            }

            // Mark payroll adjustments applied (FR-PAY-11).
            $adjIds = \App\Domains\Payroll\Models\PayslipLine::query()
                ->whereIn('payslip_id', $run->payslips()->select('id'))
                ->where('code', 'ADJUSTMENT')
                ->get()
                ->map(fn ($l) => $l->meta['adjustment_id'] ?? null)
                ->filter()
                ->all();
            if ($adjIds !== []) {
                \App\Domains\Payroll\Models\PayrollAdjustment::whereIn('id', $adjIds)
                    ->where('status', 'pending')
                    ->update(['status' => 'applied', 'applied_at' => now()]);
            }

            $run->update(['status' => 'approved', 'approved_at' => now(), 'approved_by' => $approvedBy]);
        });

        return $run->refresh();
    }

    /** (Re)create the pending approval chain for a freshly calculated run. */
    private function seedApprovalChain(PayrollRun $run): void
    {
        $run->approvals()->delete();

        foreach (PayrollApproval::DEFAULT_CHAIN as $i => $step) {
            $run->approvals()->create([
                'sequence' => $i + 1,
                'stage' => $step['stage'],
                'permission' => $step['permission'],
                'status' => 'pending',
            ]);
        }
    }

    /**
     * Act on one step of the multi-step approval chain (FR-PAY-12). Steps must be acted in order;
     * approving the last step finalises the run (settles loans, status → approved). A rejection
     * halts the chain — the run must be recalculated to restart approvals.
     */
    public function act(PayrollRun $run, PayrollApproval $approval, User $user, string $decision, ?string $note = null): PayrollApproval
    {
        if ($approval->payroll_run_id !== $run->id) {
            throw new RuntimeException('Approval step does not belong to this run.');
        }
        if ($run->status !== 'calculated') {
            throw new RuntimeException("Run is {$run->status}; approvals can only be acted while it is calculated.");
        }
        if ($approval->status !== 'pending') {
            throw new RuntimeException('This approval step has already been acted.');
        }

        // Sequential gate: no earlier step may still be pending.
        $earlierPending = $run->approvals()
            ->where('sequence', '<', $approval->sequence)
            ->where('status', '!=', 'approved')
            ->exists();
        if ($earlierPending) {
            throw new RuntimeException('An earlier approval step is still pending.');
        }

        if (! $user->can($approval->permission)) {
            throw new RuntimeException("User lacks the {$approval->permission} permission for the {$approval->stage} step.");
        }

        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new RuntimeException('Decision must be approved or rejected.');
        }

        $approval->update([
            'status' => $decision,
            'acted_by' => $user->id,
            'acted_at' => now(),
            'note' => $note,
        ]);

        // If this was the final step and all steps are approved, finalise the run.
        if ($decision === 'approved' && ! $run->approvals()->where('status', '!=', 'approved')->exists()) {
            $this->approve($run, $user->id);
        }

        return $approval->refresh();
    }

    private function persistPayslip(PayrollRun $run, Employee $employee, array $result): void
    {
        $payslip = $run->payslips()->create([
            'employee_id' => $employee->id,
            'ptkp_status' => $result['ptkp_status'],
            'ter_category' => $result['ter_category'],
            'gross' => $result['gross'],
            'taxable_gross' => $result['taxable_gross'],
            'bpjs_base' => $result['bpjs_base'],
            'biaya_jabatan' => $result['biaya_jabatan'],
            'bpjs_employee' => $result['bpjs_employee'],
            'bpjs_company' => $result['bpjs_company'],
            'pph21' => $result['pph21'],
            'other_deductions' => $result['other_deductions'],
            'net' => $result['net'],
            'breakdown' => $result['breakdown'],
            'param_versions' => $result['param_versions'],
        ]);

        foreach ($result['lines'] as $line) {
            $payslip->lines()->create([
                'salary_component_id' => $line['meta']['salary_component_id'] ?? null,
                'category' => $line['category'],
                'code' => $line['code'],
                'name' => $line['name'],
                'amount' => $line['amount'],
                'meta' => $line['meta'],
            ]);
        }
    }
}
