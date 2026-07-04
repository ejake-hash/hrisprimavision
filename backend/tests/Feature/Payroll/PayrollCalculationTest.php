<?php

namespace Tests\Feature\Payroll;

use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\Payslip;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Payroll\Services\PayrollRunService;
use Database\Seeders\ComplianceReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/**
 * End-to-end payroll accuracy: drives the real engine against hand-computed values derived from
 * the official PP 58/2023 TER tables and §6.1–6.3 BPJS rules. Zero material variance is the goal
 * (PRD §2.3). Runs on real Postgres so RLS + FORCE RLS are exercised too.
 */
class PayrollCalculationTest extends TestCase
{
    use RefreshDatabase, CreatesTenants;

    private int $tenantId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ComplianceReferenceSeeder::class);
        $tenant = $this->newTenant();
        $this->tenantId = $tenant->id;
        $this->forTenant($tenant->id);
    }

    private function service(): PayrollRunService
    {
        return app(PayrollRunService::class);
    }

    private function employee(string $ptkp, array $overrides = []): Employee
    {
        return Employee::factory()->create(array_merge([
            'ptkp_status' => $ptkp,
            'bpjs_tk_number' => 'TK-'.uniqid(),
            'jkk_risk_group' => 'II',        // rate 0,54%
            'bpjs_kesehatan_number' => null, // Kesehatan not enrolled in these cases
            'join_date' => '2020-01-01',
            'status' => 'active',
        ], $overrides));
    }

    private function assign(Employee $e, string $code, string $name, string $type, float $amount, bool $taxable, bool $bpjsBase): void
    {
        $component = SalaryComponent::create([
            'code' => $code, 'name' => $name, 'type' => $type,
            'calc_type' => 'fixed', 'taxable' => $taxable, 'is_bpjs_base' => $bpjsBase,
            'proratable' => false, 'active' => true,
        ]);

        EmployeeSalaryComponent::create([
            'employee_id' => $e->id,
            'salary_component_id' => $component->id,
            'amount' => $amount,
            'effective_date' => '2026-01-01',
        ]);
    }

    public function test_monthly_ter_gross_to_net_matches_hand_calculation(): void
    {
        $e = $this->employee('K/0'); // TER category A
        $this->assign($e, 'BASIC', 'Gaji Pokok', 'earning', 10_000_000, taxable: true, bpjsBase: true);
        $this->assign($e, 'TUNJ', 'Tunjangan', 'earning', 20_000_000, taxable: true, bpjsBase: false);

        $run = $this->service()->calculate(2026, 7); // July → monthly TER (non-December)
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        // BPJS base is basic salary only (10jt); JKK II 0,54% = 54.000; JKM 0,3% = 30.000.
        // Taxable bruto = 30.000.000 + 54.000 + 30.000 = 30.084.000 → TER A 13%.
        $this->assertSame('A', $slip->ter_category);
        $this->assertEqualsWithDelta(30_084_000, (float) $slip->taxable_gross, 0.01);
        $this->assertEqualsWithDelta(3_910_920, (float) $slip->pph21, 0.01);          // 30.084.000 × 13%
        $this->assertEqualsWithDelta(300_000, (float) $slip->bpjs_employee, 0.01);    // JHT 200k + JP 100k
        $this->assertEqualsWithDelta(30_000_000, (float) $slip->gross, 0.01);
        $this->assertEqualsWithDelta(25_789_080, (float) $slip->net, 0.01);           // gross − bpjs − pph

        $this->assertSame('calculated', $run->status);
        $this->assertSame(1, $run->employee_count);
    }

    public function test_income_below_first_bracket_is_nihil(): void
    {
        $e = $this->employee('TK/0'); // category A, 0% up to 5.400.000
        $this->assign($e, 'BASIC', 'Gaji Pokok', 'earning', 5_000_000, taxable: true, bpjsBase: true);

        $run = $this->service()->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        $this->assertEqualsWithDelta(0, (float) $slip->pph21, 0.01);
    }

    public function test_recalculation_is_idempotent(): void
    {
        $e = $this->employee('K/0');
        $this->assign($e, 'BASIC', 'Gaji Pokok', 'earning', 10_000_000, taxable: true, bpjsBase: true);

        $first = $this->service()->calculate(2026, 7);
        $second = $this->service()->calculate(2026, 7);

        $this->assertSame($first->id, $second->id); // same run, not a duplicate
        $this->assertSame(1, Payslip::where('payroll_run_id', $second->id)->count());
    }

    public function test_december_reconciliation_uses_progressive_minus_withheld(): void
    {
        $e = $this->employee('K/0'); // category A, PTKP 58.500.000
        $this->assign($e, 'BASIC', 'Gaji Pokok', 'earning', 10_000_000, taxable: true, bpjsBase: true);
        $this->assign($e, 'TUNJ', 'Tunjangan', 'earning', 20_000_000, taxable: true, bpjsBase: false);

        // Run Jan–Nov (monthly TER) then December (reconciliation).
        for ($m = 1; $m <= 11; $m++) {
            $this->service()->calculate(2026, $m);
        }
        $dec = $this->service()->calculate(2026, 12);
        $slip = Payslip::where('payroll_run_id', $dec->id)->firstOrFail();

        // Hand calc: annual bruto 12×30.084.000 = 361.008.000; biaya jabatan capped 6.000.000;
        // annual pension (JHT+JP employee) 12×300.000 = 3.600.000; netto 351.408.000;
        // PKP = 351.408.000 − 58.500.000 = 292.908.000 (already thousand-rounded);
        // progressive = 3.000.000 + 28.500.000 + 10.727.000 = 42.227.000;
        // withheld Jan–Nov = 11×3.910.920 = 43.020.120; December = −793.120 (overpayment).
        $meta = $slip->breakdown['tax']['meta'];
        $this->assertSame('december_reconciliation', $meta['method']);
        $this->assertEqualsWithDelta(292_908_000, $meta['pkp'], 0.01);
        $this->assertEqualsWithDelta(42_227_000, $meta['annual_pph'], 0.01);
        $this->assertEqualsWithDelta(-793_120, (float) $slip->pph21, 0.01);
    }
}
