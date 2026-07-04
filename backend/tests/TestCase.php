<?php

namespace Tests;

use App\Domains\Tenancy\Context\TenantContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    /** Establish an unscoped super-admin context (both layers). */
    protected function asSuperAdmin(): void
    {
        DB::statement("select set_config('app.is_super_admin', 'on', false)");
        DB::statement("select set_config('app.tenant_id', '', false)");
        app(TenantContext::class)->set(null, true);
    }

    /** Establish tenant context (app scope + Postgres GUC + spatie team). */
    protected function forTenant(int $tenantId): void
    {
        DB::statement("select set_config('app.is_super_admin', 'off', false)");
        DB::statement('select set_config(?, ?, false)', ['app.tenant_id', (string) $tenantId]);
        app(TenantContext::class)->set($tenantId, false);
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenantId);
    }

    /** Clear all tenant context (simulates an unauthenticated connection). */
    protected function clearTenantContext(): void
    {
        DB::statement("select set_config('app.tenant_id', '', false)");
        DB::statement("select set_config('app.is_super_admin', 'off', false)");
        app(TenantContext::class)->clear();
    }
}
