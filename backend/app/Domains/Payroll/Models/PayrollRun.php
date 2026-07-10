<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Tenancy\Concerns\BelongsToTenant;
use App\Domains\Tenancy\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A payroll run for one tenant/period/type (FR-PAY-1). Idempotent via the DB unique
 * (tenant_id, period_year, period_month, type).
 */
class PayrollRun extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'period_year' => 'integer',
            'period_month' => 'integer',
            'pay_date' => 'date',
            'total_gross' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'total_bpjs_employee' => 'decimal:2',
            'total_bpjs_company' => 'decimal:2',
            'total_pph21' => 'decimal:2',
            'total_net' => 'decimal:2',
            'employee_count' => 'integer',
            'calculated_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(PayrollApproval::class)->orderBy('sequence');
    }

    /**
     * First day of the pay period.
     *
     * With the default (payroll.cutoff_day = null) this is the 1st of the label
     * month. When a cutoff day D is configured, the period ends on D of the label
     * month and starts the day after D of the previous month — e.g. cutoff 25 for
     * July 2026 → 2026-06-26 .. 2026-07-25.
     */
    public function periodStart(): CarbonImmutable
    {
        $first = CarbonImmutable::create($this->period_year, $this->period_month, 1);
        $cutoff = $this->cutoffDay();

        if ($cutoff === null) {
            return $first;
        }

        $prev = $first->subMonth();

        return $prev->setDay(min($cutoff, $prev->daysInMonth))->addDay();
    }

    public function periodEnd(): CarbonImmutable
    {
        $first = CarbonImmutable::create($this->period_year, $this->period_month, 1);
        $cutoff = $this->cutoffDay();

        if ($cutoff === null) {
            return $first->endOfMonth();
        }

        return $first->setDay(min($cutoff, $first->daysInMonth));
    }

    /** Configured pay-period cutoff day (1–31), or null for calendar month. */
    private function cutoffDay(): ?int
    {
        $cutoff = app(Settings::class)->get('payroll.cutoff_day');

        return $cutoff === null ? null : (int) $cutoff;
    }
}
