<?php

namespace App\Domains\Payroll\Services;

use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\PayrollRun;
use App\Domains\Payroll\Support\PtkpCategory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * THR (Tunjangan Hari Raya) run — Permenaker 6/2016 / PP 36/2021 (§6.5):
 *   masa kerja ≥ 12 bln → 1 × upah; 1–<12 bln → (masa kerja / 12) × upah (pro-rata); < 1 bln → tidak berhak.
 * "Upah" = gaji pokok + tunjangan tetap (komponen is_bpjs_base). THR is irregular income taxed under TER
 * with the incremental method: PPh_THR = PPh(reg_bruto + THR) − PPh(reg_bruto).
 */
class ThrService
{
    public function __construct(private readonly PayrollParameterResolver $params) {}

    public function calculate(int $year, int $month, ?string $payDate = null): PayrollRun
    {
        $run = PayrollRun::firstOrCreate(
            ['period_year' => $year, 'period_month' => $month, 'type' => 'thr'],
            ['status' => 'draft', 'pay_date' => $payDate],
        );

        $ref = $run->periodEnd();
        $asOf = $ref->toDateString();

        DB::transaction(function () use ($run, $ref, $asOf) {
            $run->payslips()->each(function ($p) {
                $p->lines()->delete();
                $p->delete();
            });

            $totals = ['gross' => 0.0, 'pph' => 0.0, 'net' => 0.0, 'count' => 0];

            Employee::where('status', 'active')->orderBy('id')->chunkById(200, function ($employees) use ($run, $ref, $asOf, &$totals) {
                foreach ($employees as $employee) {
                    $result = $this->forEmployee($employee, $ref, $asOf);
                    if ($result === null) {
                        continue; // not yet eligible (< 1 month tenure)
                    }

                    $payslip = $run->payslips()->create([
                        'employee_id' => $employee->id,
                        'ptkp_status' => $result['ptkp_status'],
                        'ter_category' => $result['category'],
                        'gross' => $result['thr'],
                        'taxable_gross' => $result['thr'],
                        'pph21' => $result['pph'],
                        'net' => $result['net'],
                        'breakdown' => $result['breakdown'],
                        'param_versions' => ['as_of' => $asOf],
                    ]);
                    $payslip->lines()->createMany([
                        ['category' => 'earning', 'code' => 'THR', 'name' => 'Tunjangan Hari Raya', 'amount' => $result['thr']],
                        ['category' => 'statutory', 'code' => 'PPH21', 'name' => 'PPh 21 THR', 'amount' => $result['pph']],
                    ]);

                    $totals['gross'] += $result['thr'];
                    $totals['pph'] += $result['pph'];
                    $totals['net'] += $result['net'];
                    $totals['count']++;
                }
            });

            $run->update([
                'status' => 'calculated', 'calculated_at' => now(),
                'total_gross' => $totals['gross'], 'total_pph21' => $totals['pph'],
                'total_deductions' => $totals['pph'], 'total_net' => $totals['net'],
                'employee_count' => $totals['count'],
            ]);
        });

        return $run->refresh();
    }

    private function forEmployee(Employee $employee, Carbon|\Carbon\CarbonImmutable $ref, string $asOf): ?array
    {
        // Masa kerja counted in whole completed months.
        $tenureMonths = (int) floor(Carbon::parse($employee->join_date)->diffInMonths($ref));
        if ($tenureMonths < 1) {
            return null;
        }

        $components = EmployeeSalaryComponent::where('employee_id', $employee->id)
            ->activeOn($ref)->with('component')->get()
            ->filter(fn ($a) => $a->component && $a->component->active && $a->component->type === 'earning');

        $upah = (float) $components->where('component.is_bpjs_base', true)->sum('amount');   // gaji pokok + tunjangan tetap
        $regBruto = (float) $components->where('component.taxable', true)->sum('amount');     // approx regular monthly bruto

        $thr = $tenureMonths >= 12 ? $upah : round($tenureMonths / 12 * $upah, 2);

        $ptkpStatus = $employee->ptkp_status ?: 'TK/0';
        $category = PtkpCategory::for($ptkpStatus);

        $pphWith = round(($regBruto + $thr) * $this->params->terRate($category, $regBruto + $thr, $asOf), 0);
        $pphReg = round($regBruto * $this->params->terRate($category, $regBruto, $asOf), 0);
        $pph = max(0.0, $pphWith - $pphReg);

        return [
            'ptkp_status' => $ptkpStatus,
            'category' => $category,
            'thr' => $thr,
            'pph' => $pph,
            'net' => round($thr - $pph, 2),
            'breakdown' => [
                'tenure_months' => $tenureMonths,
                'upah' => $upah,
                'reg_bruto' => $regBruto,
                'pph_with_thr' => $pphWith,
                'pph_reg' => $pphReg,
            ],
        ];
    }
}
