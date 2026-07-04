<?php

namespace Tests\Feature\Ess;

use App\Domains\Core\Models\Employee;
use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Payroll\Services\PayrollRunService;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Database\Seeders\ComplianceReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class MyPayslipTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);
        $this->seed(ComplianceReferenceSeeder::class);
    }

    private function withBasic(Employee $e, float $amount): void
    {
        $c = SalaryComponent::firstOrCreate(['code' => 'BASIC'], ['name' => 'Gaji Pokok', 'type' => 'earning', 'taxable' => true, 'is_bpjs_base' => true, 'active' => true]);
        EmployeeSalaryComponent::create(['employee_id' => $e->id, 'salary_component_id' => $c->id, 'amount' => $amount, 'effective_date' => '2026-01-01']);
    }

    private function staffFor(Employee $employee): User
    {
        $this->forTenant($this->tenant->id);
        $user = User::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Staff', 'employee_id' => $employee->id,
            'email' => uniqid().'@test.local', 'password' => 'password', 'status' => 'active',
        ]);
        (new ProvisionTenantRoles)($this->tenant->id);
        $user->assignRole('employee');

        return $user;
    }

    public function test_employee_sees_only_their_own_finalized_payslips(): void
    {
        $me = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null]);
        $other = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null]);
        $this->withBasic($me, 8_000_000);
        $this->withBasic($other, 9_000_000);

        $run = app(PayrollRunService::class)->calculate(2026, 6);
        app(PayrollRunService::class)->approve($run, approvedBy: 1);

        Sanctum::actingAs($this->staffFor($me));
        $data = $this->getJson('/api/v1/ess/payslips')->assertOk()->json('data');

        $this->assertCount(1, $data);
        $this->assertSame(6, $data[0]['period_month']);
        $this->assertGreaterThan(0, $data[0]['net']);
    }

    public function test_draft_run_payslips_are_hidden(): void
    {
        $me = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null]);
        $this->withBasic($me, 8_000_000);
        app(PayrollRunService::class)->calculate(2026, 7); // calculated, NOT approved

        Sanctum::actingAs($this->staffFor($me));
        $this->getJson('/api/v1/ess/payslips')->assertOk()->assertJsonCount(0, 'data');
    }
}
