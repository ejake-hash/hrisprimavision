<?php

namespace App\Domains\Core\Actions;

use App\Domains\Core\Services\JobMovementService;
use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Tenancy\Support\TenantSession;

/** Apply every future-dated job movement whose effective date has arrived, across all tenants. */
class ApplyDueJobMovements
{
    public function __construct(private readonly JobMovementService $movements) {}

    public function __invoke(): int
    {
        $total = 0;

        foreach (Tenant::query()->pluck('id') as $tenantId) {
            $total += TenantSession::actAs((int) $tenantId, fn () => $this->movements->applyDue());
        }

        return $total;
    }
}
