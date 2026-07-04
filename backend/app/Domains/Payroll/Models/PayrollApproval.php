<?php

namespace App\Domains\Payroll\Models;

use App\Domains\Tenancy\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One step in a run's multi-step approval chain (FR-PAY-12). */
class PayrollApproval extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id'];

    /** The default HR → Finance → Owner chain (stage, required permission). */
    public const DEFAULT_CHAIN = [
        ['stage' => 'HR', 'permission' => 'payroll.run'],
        ['stage' => 'Finance', 'permission' => 'payroll.approve'],
        ['stage' => 'Owner', 'permission' => 'payroll.lock'],
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'acted_at' => 'datetime',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }
}
