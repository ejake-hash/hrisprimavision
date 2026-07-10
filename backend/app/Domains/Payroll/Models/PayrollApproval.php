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

    /**
     * Default Keuangan → Keuangan → Direktur chain (stage, required permission).
     * Payroll is fully owned by Finance (HR has no payroll access); the final lock is
     * withheld from finance and reserved for the Direktur (company_admin). For a strict
     * maker/checker split, create a `finance_lead` role holding payroll.approve via the
     * Role module and remove payroll.approve from `finance`.
     */
    public const DEFAULT_CHAIN = [
        ['stage' => 'Keuangan', 'permission' => 'payroll.run'],
        ['stage' => 'Keuangan', 'permission' => 'payroll.approve'],
        ['stage' => 'Direktur', 'permission' => 'payroll.lock'],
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
