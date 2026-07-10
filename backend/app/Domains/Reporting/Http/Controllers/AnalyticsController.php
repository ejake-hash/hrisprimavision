<?php

namespace App\Domains\Reporting\Http\Controllers;

use App\Domains\Reporting\Services\AnalyticsService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AnalyticsController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    /** Headcount dashboard (FR-RPT-1). */
    public function headcount(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('report.view'), 403);

        return response()->json([
            'data' => $this->analytics->headcount($request->query('from'), $request->query('to')),
        ]);
    }

    /** Payroll cost dashboard (FR-RPT-6). Finance-only — salary cost is not HR-visible. */
    public function payrollCost(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('payroll.view'), 403);

        $year = (int) ($request->query('year') ?: now()->year);

        return response()->json(['data' => $this->analytics->payrollCost($year)]);
    }

    /** Turnover / attrition analytics (FR-RPT-5). */
    public function turnover(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('report.view'), 403);

        $year = (int) ($request->query('year') ?: now()->year);

        return response()->json(['data' => $this->analytics->turnover($year)]);
    }

    /** Employee master export (FR-RPT-2). JSON, or CSV with ?format=csv. */
    public function employees(Request $request): JsonResponse|Response
    {
        abort_unless($request->user()->can('report.export'), 403);

        $rows = $this->analytics->employeeExportRows();

        if ($request->query('format') === 'csv') {
            return response($this->analytics->toCsv($rows), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="employees-'.now()->toDateString().'.csv"',
            ]);
        }

        return response()->json(['data' => $rows]);
    }
}
