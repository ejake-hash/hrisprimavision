<?php

namespace App\Domains\Tenancy\Concerns;

use App\Domains\Tenancy\Context\TenantContext;
use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Tenancy\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Applied to every tenant-scoped business model. Adds the TenantScope global
 * scope (Layer 1) and auto-fills tenant_id on create from the current context.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function ($model) {
            $column = $model->getTenantColumn();

            if ($model->getAttribute($column) === null) {
                $context = app(TenantContext::class);

                if ($context->hasTenant()) {
                    $model->setAttribute($column, $context->id());
                }
            }
        });
    }

    public function getTenantColumn(): string
    {
        return 'tenant_id';
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, $this->getTenantColumn());
    }
}
