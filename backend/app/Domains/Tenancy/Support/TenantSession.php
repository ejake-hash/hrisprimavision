<?php

namespace App\Domains\Tenancy\Support;

use App\Domains\Tenancy\Context\TenantContext;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Establishes tenant context for BOTH isolation layers (app TenantContext + Postgres GUC) and
 * spatie's team id outside the request lifecycle — for console commands and cross-tenant jobs —
 * then restores the previous context. Mirrors SetTenantContext middleware / CalculatePayrollRun.
 */
class TenantSession
{
    public static function actAs(int $tenantId, callable $callback): mixed
    {
        $context = app(TenantContext::class);
        $registrar = app(PermissionRegistrar::class);

        $prevGucTenant = DB::selectOne("select current_setting('app.tenant_id', true) as v")->v;
        $prevGucSuper = DB::selectOne("select current_setting('app.is_super_admin', true) as v")->v;
        $prevCtxTenant = $context->id();
        $prevCtxSuper = $context->isSuperAdmin();

        $context->set($tenantId, false);
        DB::statement("select set_config('app.is_super_admin', 'off', false)");
        DB::statement('select set_config(?, ?, false)', ['app.tenant_id', (string) $tenantId]);
        $registrar->setPermissionsTeamId($tenantId);

        try {
            return $callback();
        } finally {
            DB::statement('select set_config(?, ?, false)', ['app.tenant_id', (string) ($prevGucTenant ?? '')]);
            DB::statement('select set_config(?, ?, false)', ['app.is_super_admin', $prevGucSuper ?: 'off']);
            $context->set($prevCtxTenant, $prevCtxSuper);
        }
    }
}
