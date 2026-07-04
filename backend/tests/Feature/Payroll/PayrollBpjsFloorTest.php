<?php

namespace Tests\Feature\Payroll;

use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\Payslip;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Payroll\Services\PayrollRunService;
use App\Domains\Tenancy\Models\CompanyBranch;
use Database\Seeders\ComplianceReferenceSeeder;
use Database\Seeders\MinimumWageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class PayrollBpjsFloorTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ComplianceReferenceSeeder::class);
        $this->seed(MinimumWageSeeder::class);
        $tenant = $this->newTenant();
        $this->forTenant($tenant->id);
    }

    public function test_kesehatan_base_is_floored_at_regional_umk(): void
    {
        // Branch in Jawa Barat (BPS 32, UMP 2026 = 2.317.601).
        $branch = CompanyBranch::create(['tenant_id' => app(\App\Domains\Tenancy\Context\TenantContext::class)->id(), 'name' => 'Bandung', 'province_code' => '32']);

        $e = Employee::factory()->create([
            'ptkp_status' => 'TK/0',
            'branch_id' => $branch->id,
            'bpjs_tk_number' => null,           // isolate Kesehatan
            'bpjs_kesehatan_number' => 'KS-1',  // enrolled
        ]);
        $c = SalaryComponent::create([
            'code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning',
            'taxable' => true, 'is_bpjs_base' => true, 'active' => true,
        ]);
        EmployeeSalaryComponent::create([
            'employee_id' => $e->id, 'salary_component_id' => $c->id, 'amount' => 2_000_000, 'effective_date' => '2026-01-01',
        ]);

        $run = app(PayrollRunService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        // Salary 2.000.000 < UMK 2.317.601 → Kesehatan base floored to 2.317.601.
        // Employee 1% = 23.176 (rounded). No BPJS TK.
        $this->assertEqualsWithDelta(23_176, (float) $slip->bpjs_employee, 0.01);
        $this->assertTrue($slip->breakdown['bpjs']['below_umk']);
    }
}
