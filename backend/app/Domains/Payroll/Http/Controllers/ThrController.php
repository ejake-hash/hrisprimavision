<?php

namespace App\Domains\Payroll\Http\Controllers;

use App\Domains\Payroll\Http\Resources\PayrollRunResource;
use App\Domains\Payroll\Services\ThrService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ThrController extends Controller
{
    public function store(Request $request, ThrService $service): JsonResponse
    {
        abort_unless($request->user()->can('payroll.run'), 403);

        $data = $request->validate([
            'period_year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'period_month' => ['required', 'integer', 'min:1', 'max:12'],
            'pay_date' => ['nullable', 'date'],
        ]);

        $run = $service->calculate($data['period_year'], $data['period_month'], $data['pay_date'] ?? null);

        return (new PayrollRunResource($run))->response()->setStatusCode(201);
    }
}
