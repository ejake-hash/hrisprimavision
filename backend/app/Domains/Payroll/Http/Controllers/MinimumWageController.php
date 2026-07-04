<?php

namespace App\Domains\Payroll\Http\Controllers;

use App\Domains\Payroll\Models\MinimumWage;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Read-only UMP/UMK reference (§6.6). Global data; gated by payroll.view. */
class MinimumWageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('payroll.view'), 403);

        $year = (int) ($request->query('year') ?: now()->year);

        $rows = MinimumWage::where('effective_year', $year)
            ->orderBy('region_name')
            ->get(['region_code', 'region_name', 'level', 'amount', 'effective_year']);

        return response()->json(['data' => $rows]);
    }
}
