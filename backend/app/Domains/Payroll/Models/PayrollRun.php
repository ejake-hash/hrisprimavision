<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Tenancy\Concerns\BelongsToTenant;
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

    /** First day of the pay period. */
    public function periodStart(): \Carbon\CarbonImmutable
    {
        return \Carbon\CarbonImmutable::create($this->period_year, $this->period_month, 1);
    }

    public function periodEnd(): \Carbon\CarbonImmutable
    {
        return $this->periodStart()->endOfMonth();
    }
}
