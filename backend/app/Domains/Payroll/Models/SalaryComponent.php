<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Tenant-defined earning/deduction component (FR-PAY-2). */
class SalaryComponent extends Model
{
    use BelongsToTenant, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'taxable' => 'boolean',
            'is_bpjs_base' => 'boolean',
            'proratable' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EmployeeSalaryComponent::class);
    }

    public function scopeEarnings($q)
    {
        return $q->where('type', 'earning');
    }

    public function scopeDeductions($q)
    {
        return $q->where('type', 'deduction');
    }
}
