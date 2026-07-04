<?php

namespace App\Domains\Tenancy\Scopes;

use App\Domains\Tenancy\Context\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Layer 1 of tenant isolation (application). Postgres RLS is the hard Layer 2.
 * When no tenant context is set (console/seeders) or the user is a super admin,
 * this scope is a no-op and RLS (or explicit seeding) governs visibility.
 */
class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(TenantContext::class);

        if ($context->isSuperAdmin()) {
            return;
        }

        $tenantId = $context->id();

        if ($tenantId === null) {
            return;
        }

        $builder->where(
            $model->getTable().'.'.$model->getTenantColumn(),
            $tenantId,
        );
    }
}
