<?php

namespace App\Domains\Payroll\Services;

use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Attendance\Models\OvertimeRequest;
use App\Domains\Attendance\Services\OvertimeService;
use App\Domains\Core\Models\Employee;
use App\Domains\Leave\Models\LeaveRequest;
use App\Domains\Leave\Services\LeaveService;
use App\Domains\Payroll\Models\EmployeeLoan;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\PayrollAdjustment;
use App\Domains\Payroll\Models\PayrollRun;
use App\Domains\Payroll\Models\Payslip;
use App\Domains\Payroll\Support\PtkpCategory;
use App\Domains\Reimbursement\Models\ReimbursementRequest;
use App\Domains\Tenancy\Support\Settings;
use Carbon\CarbonImmutable;

/**
 * Computes one employee's gross→net payslip for a run (FR-PAY-1, §6.1–6.3).
 *
 * Tax method:
 *  - Jan–Nov (and default): monthly PPh = round(bruto × TER(category, bruto))  [PP 58/2023]
 *  - Desember (masa pajak terakhir): annual reconciliation on progressive Pasal 17 minus
 *    the PPh already withheld Jan–Nov (PMK 168/2023 §I.2).
 *
 * Taxable bruto = taxable earnings + employer-paid JKK/JKM/Kesehatan premiums (penambah bruto).
 * Employer JHT/JP are deferred benefits and are NOT added to bruto.
 */
class PayrollCalculator
{
    public function __construct(
        private readonly PayrollParameterResolver $params,
        private readonly LeaveService $leave,
        private readonly Settings $settings,
        private readonly OvertimeService $overtime,
    ) {}

    public function calculate(Employee $employee, PayrollRun $run): array
    {
        $asOf = $run->periodEnd()->toDateString();

        $assignments = EmployeeSalaryComponent::query()
            ->where('employee_id', $employee->id)
            ->activeOn($run->periodEnd())
            ->with('component')
            ->get()
            ->filter(fn ($a) => $a->component && $a->component->active);

        $lines = [];
        $grossEarnings = 0.0;   // cash paid to employee
        $taxableEarnings = 0.0; // subset that is taxable
        $bpjsBase = 0.0;        // upah base for BPJS
        $otherDeductions = 0.0; // non-statutory deductions (e.g. loan installments)

        foreach ($assignments as $a) {
            $c = $a->component;
            $amount = (float) $a->amount;

            if ($c->type === 'earning') {
                $grossEarnings += $amount;
                if ($c->taxable) {
                    $taxableEarnings += $amount;
                }
                if ($c->is_bpjs_base) {
                    $bpjsBase += $amount;
                }
                $lines[] = $this->line('earning', $c->code, $c->name, $amount, ['salary_component_id' => $c->id]);
            } else {
                $otherDeductions += $amount;
                $lines[] = $this->line('deduction', $c->code, $c->name, $amount, ['salary_component_id' => $c->id]);
            }
        }

        // Loan/kasbon installments (FR-PAY-9). Balance is not mutated here — recalculation stays
        // idempotent; the decrement happens when the run is approved (PayrollRunService::finalizeLoans).
        foreach (EmployeeLoan::where('employee_id', $employee->id)
            ->dueIn($run->period_year, $run->period_month)->get() as $loan) {
            $installment = $loan->currentInstallment();
            if ($installment > 0) {
                $otherDeductions += $installment;
                $lines[] = $this->line('deduction', 'LOAN', 'Angsuran Pinjaman'.($loan->reference ? " ({$loan->reference})" : ''), $installment, ['loan_id' => $loan->id]);
            }
        }

        // Overtime pay (§6.7): approved overtime dated in this period. Each request pays per its
        // category basis (config: overtime.categories) — PP35 pays upah/divisor × pay-weighted
        // units; per_minute/per_hour/per_day pay by configured rate. Divisor is configurable
        // (statutory 173). Overtime is taxable per category, and is NOT part of the BPJS wage base.
        $overtimeRequests = OvertimeRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereBetween('work_date', [$run->periodStart()->toDateString(), $run->periodEnd()->toDateString()])
            ->get();
        if ($overtimeRequests->isNotEmpty()) {
            $divisor = (int) $this->settings->get('overtime.hours_divisor') ?: 173;
            $hourlyRate = $bpjsBase > 0 ? $bpjsBase / $divisor : 0.0;
            $otWorkingDays = $this->leave->workingDays($run->periodStart(), $run->periodEnd());
            $otDailyRate = $otWorkingDays > 0 ? $grossEarnings / $otWorkingDays : 0.0;

            $overtimePay = 0.0;
            $overtimeTaxable = 0.0;
            foreach ($overtimeRequests as $ot) {
                $pay = $this->overtime->payFor($ot, $hourlyRate, $otDailyRate);
                if ($pay <= 0) {
                    continue;
                }
                $overtimePay += $pay;
                if ($this->overtime->isTaxable($ot)) {
                    $overtimeTaxable += $pay;
                }
            }

            if ($overtimePay > 0) {
                $overtimePay = round($overtimePay, 2);
                $grossEarnings += $overtimePay;
                $taxableEarnings += round($overtimeTaxable, 2);
                $lines[] = $this->line('earning', 'OVERTIME', 'Upah Lembur', $overtimePay, ['count' => $overtimeRequests->count()]);
            }
        }

        // Reimbursement pay-out via payroll (FR-RB-4): approved, payroll-routed claims dated in this
        // period. Non-taxable by default; taxable per category. Marked paid on run approval.
        $reimbursements = ReimbursementRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where('pay_via_payroll', true)
            ->whereDate('expense_date', '>=', $run->periodStart()->toDateString())
            ->whereDate('expense_date', '<=', $run->periodEnd()->toDateString())
            ->with('category:id,name,taxable')
            ->get();
        foreach ($reimbursements as $rb) {
            $amount = (float) $rb->amount;
            $grossEarnings += $amount;
            if ($rb->category?->taxable) {
                $taxableEarnings += $amount;
            }
            $lines[] = $this->line('earning', 'REIMBURSEMENT', 'Reimburse: '.($rb->category?->name ?? '-'), $amount, ['reimbursement_id' => $rb->id]);
        }

        // Unpaid leave cuts pay pro-rata (FR-LV-6): approved unpaid-type leave days falling in this
        // period × (monthly gross ÷ working days in the month).
        $unpaidDays = $this->unpaidLeaveDays($employee, $run);
        if ($unpaidDays > 0) {
            $monthWorkingDays = $this->leave->workingDays($run->periodStart(), $run->periodEnd());
            $dailyRate = $monthWorkingDays > 0 ? $grossEarnings / $monthWorkingDays : 0;
            $deduction = round($dailyRate * $unpaidDays, 2);
            if ($deduction > 0) {
                $otherDeductions += $deduction;
                $lines[] = $this->line('deduction', 'UNPAID_LEAVE', "Potongan Cuti Tanpa Bayar ({$unpaidDays} hari)", $deduction, ['unpaid_days' => $unpaidDays]);
            }
        }

        // Attendance-driven deductions (configurable, off by default): unexcused-absence (ALPA)
        // days and lateness minutes recorded in this period cut pay. Toggle via tenant settings
        // payroll.deduct_alpa / payroll.deduct_late; rates default to the pro-rata daily rate and
        // per-minute daily rate, each overridable to a fixed nominal. Placed after unpaid leave so
        // the daily rate uses the same pre-adjustment gross basis.
        if ($this->settings->get('payroll.deduct_alpa') || $this->settings->get('payroll.deduct_late')) {
            $workingDays = $this->leave->workingDays($run->periodStart(), $run->periodEnd());
            $dailyRate = $workingDays > 0 ? $grossEarnings / $workingDays : 0.0;

            $records = AttendanceRecord::where('employee_id', $employee->id)
                ->whereBetween('work_date', [$run->periodStart()->toDateString(), $run->periodEnd()->toDateString()])
                ->get(['status', 'late_minutes']);

            if ($this->settings->get('payroll.deduct_alpa')) {
                $alpaDays = $records->whereIn('status', (array) $this->settings->get('payroll.alpa_statuses'))->count();
                if ($alpaDays > 0) {
                    $perDay = $this->settings->get('payroll.alpa_deduction_per_day');
                    $perDay = $perDay !== null ? (float) $perDay : $dailyRate;
                    $deduction = round($perDay * $alpaDays, 2);
                    if ($deduction > 0) {
                        $otherDeductions += $deduction;
                        $lines[] = $this->line('deduction', 'ALPA', "Potongan Absen/ALPA ({$alpaDays} hari)", $deduction, ['alpa_days' => $alpaDays]);
                    }
                }
            }

            if ($this->settings->get('payroll.deduct_late')) {
                $lateMinutes = (int) $records->sum('late_minutes');
                if ($lateMinutes > 0) {
                    $perMinute = $this->settings->get('payroll.late_deduction_per_minute');
                    if ($perMinute === null) {
                        $minutesPerDay = (int) $this->settings->get('payroll.minutes_per_workday') ?: 480;
                        $perMinute = $minutesPerDay > 0 ? $dailyRate / $minutesPerDay : 0.0;
                    }
                    $deduction = round((float) $perMinute * $lateMinutes, 2);
                    if ($deduction > 0) {
                        $otherDeductions += $deduction;
                        $lines[] = $this->line('deduction', 'LATE', "Potongan Keterlambatan ({$lateMinutes} menit)", $deduction, ['late_minutes' => $lateMinutes]);
                    }
                }
            }
        }

        // Payroll adjustments — rapel/retro/koreksi (FR-PAY-11): pending adjustments targeting this
        // (year, month). Earnings add to gross (and to PPh bruto if taxable); deductions reduce net.
        // Placed after unpaid leave so an adjustment earning does not inflate the unpaid daily rate.
        // Marked 'applied' on run approval (see PayrollRunService::approve).
        $adjustments = PayrollAdjustment::where('employee_id', $employee->id)
            ->where('status', 'pending')
            ->where('period_year', $run->period_year)
            ->where('period_month', $run->period_month)
            ->get();
        foreach ($adjustments as $adj) {
            $amount = (float) $adj->amount;
            if ($adj->kind === 'earning') {
                $grossEarnings += $amount;
                if ($adj->taxable) {
                    $taxableEarnings += $amount;
                }
                $lines[] = $this->line('earning', 'ADJUSTMENT', 'Penyesuaian: '.$adj->reason, $amount, ['adjustment_id' => $adj->id]);
            } else {
                $otherDeductions += $amount;
                $lines[] = $this->line('deduction', 'ADJUSTMENT', 'Koreksi: '.$adj->reason, $amount, ['adjustment_id' => $adj->id]);
            }
        }

        $bpjs = $this->computeBpjs($employee, $bpjsBase, $asOf, $lines);

        // Penambah bruto: employer JKK + JKM + Kesehatan premiums.
        $taxableGross = $taxableEarnings
            + $bpjs['employer']['JKK'] + $bpjs['employer']['JKM'] + $bpjs['employer']['KESEHATAN'];

        $ptkpStatus = $employee->ptkp_status ?: 'TK/0';
        $category = PtkpCategory::for($ptkpStatus);

        $tax = $run->period_month === 12 && $run->type === 'regular'
            ? $this->december($employee, $run, $taxableGross, $bpjs['employee_pension'], $ptkpStatus, $asOf)
            : $this->monthlyTer($category, $taxableGross, $asOf);

        if ($tax['pph21'] != 0.0) {
            $lines[] = $this->line('statutory', 'PPH21', 'PPh 21', $tax['pph21'], $tax['meta']);
        }

        $bjabatan = round(min($taxableGross * 0.05, 500_000), 2); // monthly biaya jabatan (reporting)

        $net = round($grossEarnings - $bpjs['employee_total'] - $tax['pph21'] - $otherDeductions, 2);

        return [
            'ptkp_status' => $ptkpStatus,
            'ter_category' => $category,
            'gross' => round($grossEarnings, 2),
            'taxable_gross' => round($taxableGross, 2),
            'bpjs_base' => round($bpjsBase, 2),
            'biaya_jabatan' => $bjabatan,
            'bpjs_employee' => round($bpjs['employee_total'], 2),
            'bpjs_company' => round($bpjs['employer_total'], 2),
            'pph21' => round($tax['pph21'], 2),
            'other_deductions' => round($otherDeductions, 2),
            'net' => $net,
            'lines' => $lines,
            'breakdown' => [
                'bpjs' => $bpjs,
                'tax' => $tax,
                'taxable_earnings' => $taxableEarnings,
            ],
            'param_versions' => ['as_of' => $asOf],
        ];
    }

    /** Approved unpaid-leave working days that fall within the run period (FR-LV-6). */
    private function unpaidLeaveDays(Employee $employee, PayrollRun $run): int
    {
        $periodStart = $run->periodStart();
        $periodEnd = $run->periodEnd();

        $requests = LeaveRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereHas('leaveType', fn ($q) => $q->where('paid', false))
            ->whereDate('start_date', '<=', $periodEnd)
            ->whereDate('end_date', '>=', $periodStart)
            ->get();

        $days = 0;
        foreach ($requests as $req) {
            $from = CarbonImmutable::parse($req->start_date)->max($periodStart);
            $to = CarbonImmutable::parse($req->end_date)->min($periodEnd);
            $days += $this->leave->workingDays($from, $to);
        }

        return $days;
    }

    /** BPJS contributions (§6.1–6.2). Rounded to whole rupiah. */
    private function computeBpjs(Employee $employee, float $base, string $asOf, array &$lines): array
    {
        $employer = ['JHT' => 0.0, 'JP' => 0.0, 'JKK' => 0.0, 'JKM' => 0.0, 'KESEHATAN' => 0.0];
        $employee_side = ['JHT' => 0.0, 'JP' => 0.0, 'KESEHATAN' => 0.0];

        $hasTk = ! empty($employee->bpjs_tk_number);
        $hasKes = ! empty($employee->bpjs_kesehatan_number);

        if ($hasTk) {
            if ($jht = $this->params->bpjs('JHT', $asOf)) {
                $employer['JHT'] = round($base * (float) $jht->employer_rate, 0);
                $employee_side['JHT'] = round($base * (float) $jht->employee_rate, 0);
            }

            if ($jp = $this->params->bpjs('JP', $asOf)) {
                $jpBase = $jp->wage_cap !== null ? min($base, (float) $jp->wage_cap) : $base;
                $employer['JP'] = round($jpBase * (float) $jp->employer_rate, 0);
                $employee_side['JP'] = round($jpBase * (float) $jp->employee_rate, 0);
            }

            if ($jkm = $this->params->bpjs('JKM', $asOf)) {
                $employer['JKM'] = round($base * (float) $jkm->employer_rate, 0);
            }

            $jkkRate = $this->params->jkkRate($employee->jkk_risk_group ?: 'I', $asOf);
            $employer['JKK'] = round($base * $jkkRate, 0);
        }

        $belowUmk = false;
        if ($hasKes && ($kes = $this->params->bpjs('KESEHATAN', $asOf))) {
            // §6.2: Kesehatan wage base is floored at the regional UMK/UMP (employee's branch province)
            // and capped at the program cap: base clamped to [floor, cap].
            $year = (int) substr($asOf, 0, 4);
            $floor = $this->params->minimumWage($employee->branch?->province_code, $year);

            $kesBase = $base;
            if ($floor !== null && $kesBase < $floor) {
                $kesBase = $floor;
                $belowUmk = true;
            }
            if ($kes->wage_cap !== null) {
                $kesBase = min($kesBase, (float) $kes->wage_cap);
            }

            $employer['KESEHATAN'] = round($kesBase * (float) $kes->employer_rate, 0);
            $employee_side['KESEHATAN'] = round($kesBase * (float) $kes->employee_rate, 0);
        }

        foreach ($employee_side as $prog => $amt) {
            if ($amt > 0) {
                $lines[] = $this->line('statutory', "BPJS_$prog", "BPJS $prog (karyawan)", $amt, ['portion' => 'employee']);
            }
        }

        $employeeTotal = array_sum($employee_side);
        $employerTotal = array_sum($employer);

        return [
            'employer' => $employer,
            'employee' => $employee_side,
            'employee_total' => $employeeTotal,
            'employer_total' => $employerTotal,
            'employee_pension' => $employee_side['JHT'] + $employee_side['JP'], // annual pengurang for December
            'below_umk' => $belowUmk,
        ];
    }

    /** Jan–Nov monthly TER method. */
    private function monthlyTer(string $category, float $bruto, string $asOf): array
    {
        $rate = $this->params->terRate($category, $bruto, $asOf);

        return [
            'pph21' => round($bruto * $rate, 0),
            'meta' => ['method' => 'ter_monthly', 'category' => $category, 'rate' => $rate, 'bruto' => $bruto],
        ];
    }

    /**
     * December reconciliation: annual PPh (progressive) minus PPh already withheld Jan–Nov.
     * Prior months are read from this year's regular payslips for the employee.
     */
    private function december(Employee $employee, PayrollRun $run, float $decBruto, float $decPension, string $ptkpStatus, string $asOf): array
    {
        $prior = Payslip::query()
            ->where('employee_id', $employee->id)
            ->whereHas('run', fn ($q) => $q->where('period_year', $run->period_year)
                ->where('period_month', '<', 12)
                ->where('type', 'regular'))
            ->get();

        $annualBruto = $decBruto + (float) $prior->sum('taxable_gross');
        $priorWithheld = (float) $prior->sum('pph21');
        $annualPension = $decPension + (float) $prior->sum(fn ($p) => (float) ($p->breakdown['bpjs']['employee_pension'] ?? 0));

        $biayaJabatan = min($annualBruto * 0.05, 6_000_000);
        $netto = $annualBruto - $biayaJabatan - $annualPension;
        $ptkp = $this->params->ptkp($ptkpStatus, $asOf);
        $pkp = max(0.0, floor(($netto - $ptkp) / 1000) * 1000);

        $annualPph = $this->params->progressiveTax($pkp, $asOf);
        $decemberPph = round($annualPph - $priorWithheld, 0);

        return [
            'pph21' => $decemberPph,
            'meta' => [
                'method' => 'december_reconciliation',
                'annual_bruto' => $annualBruto,
                'biaya_jabatan' => $biayaJabatan,
                'annual_pension' => $annualPension,
                'ptkp' => $ptkp,
                'pkp' => $pkp,
                'annual_pph' => $annualPph,
                'prior_withheld' => $priorWithheld,
            ],
        ];
    }

    private function line(string $category, string $code, string $name, float $amount, array $meta = []): array
    {
        return compact('category', 'code', 'name', 'amount', 'meta');
    }
}
