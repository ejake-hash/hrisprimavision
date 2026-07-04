<?php

namespace App\Domains\Payroll\Http\Controllers;

use App\Domains\Payroll\Http\Resources\PayslipResource;
use App\Domains\Payroll\Models\PayrollRun;
use App\Domains\Payroll\Models\Payslip;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class PayslipController extends Controller
{
    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index(PayrollRun $run): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Payslip::class);

        return PayslipResource::collection(
            $run->payslips()->with('employee:id,employee_number,full_name')->orderBy('id')->paginate(50),
        );
    }

    public function show(Payslip $payslip): PayslipResource
    {
        $this->authorize('view', $payslip);

        return new PayslipResource($payslip->load(['employee:id,employee_number,full_name', 'lines']));
    }

    /** Digital payslip PDF in Bahasa Indonesia (FR-PAY-5). */
    public function download(Payslip $payslip): Response
    {
        $this->authorize('view', $payslip);

        $payslip->load(['employee:id,employee_number,full_name', 'lines', 'run', 'tenant:id,name']);

        $lines = $payslip->lines;

        $pdf = Pdf::loadView('payroll.payslip', [
            'payslip' => $payslip,
            'employee' => $payslip->employee,
            'company' => $payslip->tenant?->name ?? config('app.name'),
            'periodLabel' => self::MONTHS[$payslip->run->period_month].' '.$payslip->run->period_year
                .($payslip->run->type !== 'regular' ? ' ('.strtoupper($payslip->run->type).')' : ''),
            'earnings' => $lines->where('category', 'earning')->values(),
            'deductions' => $lines->whereIn('category', ['deduction', 'statutory'])->values(),
            'totalDeductions' => (float) $payslip->bpjs_employee + (float) $payslip->pph21 + (float) $payslip->other_deductions,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4');

        $name = 'slip-gaji-'.$payslip->employee->employee_number.'-'.$payslip->run->period_year.sprintf('%02d', $payslip->run->period_month).'.pdf';

        return $pdf->download($name);
    }
}
