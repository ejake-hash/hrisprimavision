<?php

namespace App\Domains\Core\Actions;

use App\Domains\Core\Models\EmployeeContract;
use App\Domains\Core\Models\EmployeeDocument;
use App\Domains\Ess\Services\Notifier;
use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Tenancy\Support\TenantSession;
use Illuminate\Support\Carbon;

/**
 * Contract & document expiry reminders (FR-CORE-5, FR-CORE-11). Notifies HR (holders of
 * employee.update) when a contract's end_date or a document's expiry_date lands exactly $days out —
 * an exact-threshold match (e.g. H-30) so a daily cron notifies once per item, not every day.
 */
class SendExpiryReminders
{
    public function __construct(private readonly Notifier $notifier) {}

    /** Returns the number of reminder notifications fanned out. */
    public function __invoke(int $days = 30): int
    {
        $target = Carbon::today()->addDays($days)->toDateString();
        $total = 0;

        foreach (Tenant::query()->pluck('id') as $tenantId) {
            $total += TenantSession::actAs((int) $tenantId, function () use ($tenantId, $target) {
                $sent = 0;

                $contracts = EmployeeContract::with('employee:id,employee_number,full_name')
                    ->where('status', 'active')
                    ->whereDate('end_date', $target)
                    ->get();
                foreach ($contracts as $c) {
                    $sent += $this->notifier->toApprovers((int) $tenantId, 'employee.update', 'contract.expiring',
                        'Kontrak akan berakhir',
                        "{$c->employee?->full_name}: kontrak {$c->type} berakhir {$c->end_date?->toDateString()}",
                        ['employee_id' => $c->employee_id, 'contract_id' => $c->id, 'url' => '/employees']);
                }

                $documents = EmployeeDocument::with('employee:id,employee_number,full_name')
                    ->whereDate('expiry_date', $target)
                    ->get();
                foreach ($documents as $d) {
                    $sent += $this->notifier->toApprovers((int) $tenantId, 'employee.update', 'document.expiring',
                        'Dokumen akan kedaluwarsa',
                        "{$d->employee?->full_name}: {$d->name} kedaluwarsa {$d->expiry_date?->toDateString()}",
                        ['employee_id' => $d->employee_id, 'document_id' => $d->id, 'url' => '/employees']);
                }

                return $sent;
            });
        }

        return $total;
    }
}
