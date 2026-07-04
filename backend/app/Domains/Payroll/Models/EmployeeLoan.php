<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Employee loan / kasbon (FR-PAY-9). */
class EmployeeLoan extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'principal' => 'decimal:2',
            'installment_amount' => 'decimal:2',
            'remaining_balance' => 'decimal:2',
            'tenor_months' => 'integer',
            'installments_paid' => 'integer',
            'start_year' => 'integer',
            'start_month' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** Loans that should have an installment deducted in the given period. */
    public function scopeDueIn($q, int $year, int $month)
    {
        return $q->where('status', 'active')
            ->where('remaining_balance', '>', 0)
            ->where(fn ($w) => $w->where('start_year', '<', $year)
                ->orWhere(fn ($x) => $x->where('start_year', $year)->where('start_month', '<=', $month)));
    }

    /** The installment actually charged this period (never more than the balance). */
    public function currentInstallment(): float
    {
        return min((float) $this->installment_amount, (float) $this->remaining_balance);
    }
}
