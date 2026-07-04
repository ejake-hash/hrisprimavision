<?php

use App\Domains\Tenancy\Support\Rls;
use Illuminate\Database\Migrations\Migration;

/**
 * Layer 2 tenant isolation (Postgres RLS) for M0 business tables.
 *
 * Auth-critical tables (users, personal_access_tokens, sessions) and the
 * tenants table are intentionally excluded: they are read during authentication
 * *before* tenant context can be established, so they rely on the application
 * TenantScope + unique(tenant_id, email). Business tables from M1 onward
 * (employees, payslips, …) all get FORCE RLS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Rls::enable('company_branches');
        Rls::enable('subscriptions');
        Rls::enable('audit_logs');
    }

    public function down(): void
    {
        Rls::disable('audit_logs');
        Rls::disable('subscriptions');
        Rls::disable('company_branches');
    }
};
