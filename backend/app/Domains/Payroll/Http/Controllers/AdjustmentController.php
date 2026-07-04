<?php

namespace App\Domains\Payroll\Http\Controllers;

use App\Domains\Payroll\Models\PayrollAdjustment;
use App\Domains\Payroll\Services\PayrollAdjustmentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Payroll adjustments — rapel/retro (FR-PAY-11). */
class AdjustmentController extends Controller
{
    public function __construct(private readonly PayrollAdjustmentService $service) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('payroll.view'), 403);

        $query = PayrollAdjustment::with('employee:id,employee_number,full_name');
        foreach (['employee_id', 'period_year', 'period_month', 'status'] as $f) {
            if ($v = $request->query($f)) {
                $query->where($f, $v);
            }
        }

        return response()->json(['data' => $query->orderByDesc('id')->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('payroll.run'), 403);

        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('tenant_id', $request->user()->tenant_id)],
            'period_year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'period_month' => ['required', 'integer', 'min:1', 'max:12'],
            'kind' => ['required', Rule::in(['earning', 'deduction'])],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:255'],
            'taxable' => ['boolean'],
        ]);

        try {
            $adj = $this->service->record(
                $data['employee_id'], $data['period_year'], $data['period_month'],
                $data['kind'], (float) $data['amount'], $data['reason'],
                (bool) ($data['taxable'] ?? true), $request->user()->id,
            );
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['data' => $adj], 201);
    }

    public function void(Request $request, PayrollAdjustment $adjustment): JsonResponse
    {
        abort_unless($request->user()->can('payroll.run'), 403);

        try {
            $adj = $this->service->void($adjustment);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['data' => $adj]);
    }
}
