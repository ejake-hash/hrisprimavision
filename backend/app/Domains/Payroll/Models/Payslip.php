<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Per-employee computed result within a run (FR-PAY-5). */
class Payslip extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'gross' => 'decimal:2',
            'taxable_gross' => 'decimal:2',
            'bpjs_base' => 'decimal:2',
            'biaya_jabatan' => 'decimal:2',
            'bpjs_employee' => 'decimal:2',
            'bpjs_company' => 'decimal:2',
            'pph21' => 'decimal:2',
            'other_deductions' => 'decimal:2',
            'net' => 'decimal:2',
            'working_days' => 'integer',
            'paid_days' => 'integer',
            'breakdown' => 'array',
            'param_versions' => 'array',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayslipLine::class);
    }
}
