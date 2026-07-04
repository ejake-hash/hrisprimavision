<?php

namespace Tests\Feature\Tenancy;

use App\Domains\Tenancy\Models\CompanyBranch;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Layer 2 (Postgres RLS) proven INDEPENDENTLY of Eloquent: queries go through
 * the raw query builder, which carries no TenantScope — only RLS can filter it.
 */
class RlsPolicyTest extends TestCase
{
    use RefreshDatabase;

    private int $tenantAId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->asSuperAdmin();
        $tenantA = Tenant::create(['name' => 'Tenant A', 'status' => 'active']);
        $tenantB = Tenant::create(['name' => 'Tenant B', 'status' => 'active']);
        $this->tenantAId = $tenantA->id;
        CompanyBranch::create(['tenant_id' => $tenantA->id, 'name' => 'A HQ']);
        CompanyBranch::create(['tenant_id' => $tenantB->id, 'name' => 'B HQ']);
    }

    public function test_rls_blocks_cross_tenant_raw_query(): void
    {
        $this->forTenant($this->tenantAId);

        $this->assertSame(1, DB::table('company_branches')->count());
    }

    public function test_rls_denies_all_rows_without_context(): void
    {
        $this->clearTenantContext();

        $this->assertSame(0, DB::table('company_branches')->count());
    }

    public function test_rls_grants_super_admin_full_visibility(): void
    {
        $this->asSuperAdmin();

        $this->assertSame(2, DB::table('company_branches')->count());
    }
}
