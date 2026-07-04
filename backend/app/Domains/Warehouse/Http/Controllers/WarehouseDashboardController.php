<?php

namespace App\Domains\Warehouse\Http\Controllers;

use App\Domains\Warehouse\Services\WarehouseReportService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class WarehouseDashboardController extends Controller
{
    public function __construct(private readonly WarehouseReportService $reports) {}

    /** KPI summary, low-stock alerts and inventory valuation. */
    public function overview(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        return response()->json($this->reports->overview());
    }

    /** Stock-mutation report for a date range (defaults to the current month). */
    public function mutations(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('warehouse.view'), 403);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : now()->startOfMonth();
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : now()->endOfDay();

        return response()->json($this->reports->mutations($from, $to));
    }
}
