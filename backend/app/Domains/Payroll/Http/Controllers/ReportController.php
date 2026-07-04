<?php

namespace App\Domains\Payroll\Http\Controllers;

use App\Domains\Payroll\Models\PayrollRun;
use App\Domains\Payroll\Services\PayrollReportService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function __construct(private readonly PayrollReportService $reports) {}

    /** BPJS SIPP recap (FR-RPT-3). JSON, or CSV with ?format=csv. */
    public function sipp(Request $request, PayrollRun $run): JsonResponse|Response
    {
        abort_unless($request->user()->can('report.sipp'), 403);

        $rows = $this->reports->sipp($run);

        return $this->respond($request, $rows, "sipp-{$run->period_year}-{$run->period_month}.csv");
    }

    /** PPh 21 recap (report.pph21). JSON, or CSV with ?format=csv. */
    public function pph21(Request $request, PayrollRun $run): JsonResponse|Response
    {
        abort_unless($request->user()->can('report.pph21'), 403);

        $rows = $this->reports->pph21($run);

        return $this->respond($request, $rows, "pph21-{$run->period_year}-{$run->period_month}.csv");
    }

    /** Bank disbursement file for a run (FR-PAY-10). JSON, or CSV with ?format=csv. */
    public function disbursement(Request $request, PayrollRun $run): JsonResponse|Response
    {
        abort_unless($request->user()->can('payroll.disburse'), 403);

        $rows = $this->reports->disbursement($run);

        return $this->respond($request, $rows, "disbursement-{$run->period_year}-{$run->period_month}.csv");
    }

    /** Annual bukti potong 1721-A1 for an employee (FR-PAY-14). */
    public function buktiPotong(Request $request, \App\Domains\Core\Models\Employee $employee): JsonResponse
    {
        abort_unless($request->user()->can('report.pph21') || $request->user()->can('payroll.view'), 403);

        $year = (int) ($request->query('year') ?: now()->year);

        return response()->json(['data' => $this->reports->buktiPotongA1($employee->id, $year)]);
    }

    private function respond(Request $request, array $rows, string $filename): JsonResponse|Response
    {
        if ($request->query('format') === 'csv') {
            return response($this->reports->toCsv($rows), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        return response()->json(['data' => $rows]);
    }
}
