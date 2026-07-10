<?php

namespace App\Domains\Attendance\Models;

use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Roster entry — one shift assigned to one employee on one date (FR-ATT-8). */
class ShiftAssignment extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['work_date' => 'date'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function rosterPeriod(): BelongsTo
    {
        return $this->belongsTo(RosterPeriod::class);
    }

    /**
     * Only assignments that actually govern attendance/payroll: a direct/legacy
     * assignment (no period) or one whose proposal period has been approved.
     * Draft/submitted/rejected proposals are excluded so they never affect live data.
     */
    public function scopeEffective(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('roster_period_id')
                ->orWhereHas('rosterPeriod', fn (Builder $p) => $p->where('status', RosterPeriod::APPROVED));
        });
    }
}
