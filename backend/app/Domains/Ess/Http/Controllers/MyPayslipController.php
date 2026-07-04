<?php

namespace App\Domains\Ess\Http\Controllers;

use App\Domains\Payroll\Models\Payslip;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Employee self-service payslip access (FR-ESS-2 / FR-PAY-5). Lists the signed-in employee's own
 * finalized payslips; the existing payslip show/PDF endpoints already authorize own access via
 * PayslipPolicy (payslip.view_own + employee_id match).
 */
class MyPayslipController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('payslip.view_own') || $request->user()->can('payslip.view_any'), 403);
        abort_if($request->user()->employee_id === null, 422, 'Akun tidak tertaut ke data karyawan.');

        $slips = Payslip::query()
            ->where('employee_id', $request->user()->employee_id)
            ->whereHas('run', fn ($q) => $q->whereIn('status', ['approved', 'paid', 'locked']))
            ->with('run:id,period_year,period_month,type,status')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Payslip $s) => [
                'id' => $s->id,
                'period_year' => $s->run?->period_year,
                'period_month' => $s->run?->period_month,
                'type' => $s->run?->type,
                'gross' => (float) $s->gross,
                'bpjs_employee' => (float) $s->bpjs_employee,
                'pph21' => (float) $s->pph21,
                'other_deductions' => (float) $s->other_deductions,
                'net' => (float) $s->net,
            ]);

        return response()->json(['data' => $slips]);
    }
}
