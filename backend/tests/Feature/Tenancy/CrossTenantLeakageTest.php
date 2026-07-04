<?php

namespace Tests\Feature\Tenancy;

use App\Domains\Tenancy\Models\CompanyBranch;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Layer 1 (Eloquent global scope) tenant isolation. */
class CrossTenantLeakageTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;

    private Tenant $tenantB;

    private CompanyBranch $branchA;

    private CompanyBranch $branchB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->asSuperAdmin();
        $this->tenantA = Tenant::create(['name' => 'Tenant A', 'status' => 'active']);
        $this->tenantB = Tenant::create(['name' => 'Tenant B', 'status' => 'active']);
        $this->branchA = CompanyBranch::create(['tenant_id' => $this->tenantA->id, 'name' => 'A HQ']);
        $this->branchB = CompanyBranch::create(['tenant_id' => $this->tenantB->id, 'name' => 'B HQ']);
    }

    public function test_tenant_sees_only_its_own_branches(): void
    {
        $this->forTenant($this->tenantA->id);

        $this->assertSame(1, CompanyBranch::count());
        $this->assertSame($this->tenantA->id, CompanyBranch::sole()->tenant_id);
    }

    public function test_switching_tenant_switches_visibility(): void
    {
        $this->forTenant($this->tenantB->id);

        $this->assertSame(1, CompanyBranch::count());
        $this->assertSame('B HQ', CompanyBranch::sole()->name);
    }

    public function test_cannot_find_another_tenants_record_by_id(): void
    {
        $this->forTenant($this->tenantA->id);

        $this->assertNull(CompanyBranch::find($this->branchB->id));
        $this->assertNotNull(CompanyBranch::find($this->branchA->id));
    }
}
