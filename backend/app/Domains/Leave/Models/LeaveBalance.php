<?php

namespace App\Domains\Leave\Models;

use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Per-employee/type/year leave balance (FR-LV-2). */
class LeaveBalance extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'entitled' => 'decimal:2',
            'taken' => 'decimal:2',
            'pending' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    /** Days still bookable = entitled − taken − pending. */
    public function available(): float
    {
        return (float) $this->entitled - (float) $this->taken - (float) $this->pending;
    }
}
