<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Per-employee recurring salary assignment, versioned by effective_date. */
class EmployeeSalaryComponent extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'effective_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(SalaryComponent::class, 'salary_component_id');
    }

    /** Rows in force on $date: effective on/before it, not yet ended. */
    public function scopeActiveOn($q, $date)
    {
        return $q->whereDate('effective_date', '<=', $date)
            ->where(fn ($w) => $w->whereNull('end_date')->orWhereDate('end_date', '>=', $date));
    }
}
