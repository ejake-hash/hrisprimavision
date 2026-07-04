<?php

namespace Tests\Feature\Employee;

use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class EmployeeIsolationTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenantA;

    private Tenant $tenantB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantA = $this->newTenant();
        $this->forTenant($this->tenantA->id);
        Employee::factory()->create(['full_name' => 'Alice A']);

        $this->asSuperAdmin();
        $this->tenantB = Tenant::create(['name' => 'T-B', 'status' => 'active']);
        $this->forTenant($this->tenantB->id);
        Employee::factory()->create(['full_name' => 'Bob B']);
    }

    public function test_eloquent_scope_isolates_employees(): void
    {
        $this->forTenant($this->tenantA->id);

        $this->assertSame(1, Employee::count());
        $this->assertSame('Alice A', Employee::sole()->full_name);
    }

    public function test_rls_isolates_raw_query(): void
    {
        $this->forTenant($this->tenantB->id);

        $this->assertSame(1, DB::table('employees')->count());
    }

    public function test_no_context_hides_all_employees(): void
    {
        $this->clearTenantContext();

        $this->assertSame(0, DB::table('employees')->count());
    }
}
