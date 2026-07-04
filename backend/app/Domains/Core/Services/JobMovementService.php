<?php

namespace App\Domains\Core\Services;

use App\Domains\Core\Models\Employee;
use App\Domains\Core\Models\EmploymentHistory;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\SalaryComponent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Job movement — promotion / mutation / transfer / salary adjustment (FR-CORE-8). Records the change
 * on employment_histories with effective-dating; a movement effective today or earlier is applied to
 * the employee record immediately, a future-dated one is applied by movements:apply-due on its date.
 * A salary change is written as a new effective-dated BASIC component so it flows into the next
 * payroll run (which resolves salary by effective_date).
 */
class JobMovementService
{
    public const EVENT_TYPES = ['promotion', 'mutation', 'transfer', 'salary_adjustment'];

    public function record(int $employeeId, string $effectiveDate, string $eventType, ?int $toPositionId, ?int $toDepartmentId, ?float $toBaseSalary, ?string $note = null): EmploymentHistory
    {
        if (! in_array($eventType, self::EVENT_TYPES, true)) {
            throw new RuntimeException("Jenis mutasi tidak dikenal: {$eventType}.");
        }
        if ($toPositionId === null && $toDepartmentId === null && $toBaseSalary === null) {
            throw new RuntimeException('Mutasi harus mengubah minimal satu: posisi, departemen, atau gaji.');
        }

        $employee = Employee::findOrFail($employeeId);

        $history = EmploymentHistory::create([
            'employee_id' => $employeeId,
            'event_type' => $eventType,
            'effective_date' => $effectiveDate,
            'from_position_id' => $employee->position_id,
            'to_position_id' => $toPositionId,
            'from_department_id' => $employee->department_id,
            'to_department_id' => $toDepartmentId,
            'from_salary' => $this->currentBaseSalary($employeeId, $effectiveDate),
            'to_salary' => $toBaseSalary,
            'note' => $note,
        ]);

        if (Carbon::parse($effectiveDate)->lte(Carbon::today())) {
            $this->apply($history);
        }

        return $history->refresh();
    }

    /** Apply one movement to the employee record + salary (idempotent). */
    public function apply(EmploymentHistory $history): void
    {
        if ($history->applied_at !== null) {
            return;
        }

        DB::transaction(function () use ($history) {
            $employee = Employee::findOrFail($history->employee_id);

            $changes = [];
            if ($history->to_position_id !== null) {
                $changes['position_id'] = $history->to_position_id;
            }
            if ($history->to_department_id !== null) {
                $changes['department_id'] = $history->to_department_id;
            }
            if ($changes !== []) {
                $employee->fill($changes)->save();
            }

            if ($history->to_salary !== null) {
                $this->applySalaryChange($history->employee_id, (float) $history->to_salary, $history->effective_date->toDateString());
            }

            $history->update(['applied_at' => now()]);
        });
    }

    /** Apply every pending movement whose effective date has arrived. Returns the count applied. */
    public function applyDue(): int
    {
        $due = EmploymentHistory::whereNull('applied_at')
            ->whereDate('effective_date', '<=', Carbon::today())
            ->get();

        foreach ($due as $history) {
            $this->apply($history);
        }

        return $due->count();
    }

    private function currentBaseSalary(int $employeeId, string $onDate): ?float
    {
        $basic = SalaryComponent::where('code', 'BASIC')->first();
        if ($basic === null) {
            return null;
        }

        $amount = EmployeeSalaryComponent::where('employee_id', $employeeId)
            ->where('salary_component_id', $basic->id)
            ->activeOn($onDate)
            ->orderByDesc('effective_date')
            ->value('amount');

        return $amount !== null ? (float) $amount : null;
    }

    private function applySalaryChange(int $employeeId, float $newAmount, string $effectiveDate): void
    {
        $basic = SalaryComponent::where('code', 'BASIC')->first();
        if ($basic === null) {
            return; // no base component configured — history still records the intended salary
        }

        // Close the currently-open BASIC assignment the day before the new one takes effect.
        $prevDay = Carbon::parse($effectiveDate)->subDay()->toDateString();
        EmployeeSalaryComponent::where('employee_id', $employeeId)
            ->where('salary_component_id', $basic->id)
            ->whereNull('end_date')
            ->whereDate('effective_date', '<=', $prevDay)
            ->update(['end_date' => $prevDay]);

        EmployeeSalaryComponent::create([
            'employee_id' => $employeeId,
            'salary_component_id' => $basic->id,
            'amount' => $newAmount,
            'effective_date' => $effectiveDate,
        ]);
    }
}
