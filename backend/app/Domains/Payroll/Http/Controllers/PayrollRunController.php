<?php

namespace App\Domains\Payroll\Http\Controllers;

use App\Domains\Payroll\Http\Requests\StorePayrollRunRequest;
use App\Domains\Payroll\Http\Resources\PayrollApprovalResource;
use App\Domains\Payroll\Http\Resources\PayrollRunResource;
use App\Domains\Payroll\Jobs\CalculatePayrollRun;
use App\Domains\Payroll\Models\PayrollApproval;
use App\Domains\Payroll\Models\PayrollRun;
use App\Domains\Payroll\Services\PayrollRunService;
use App\Domains\Tenancy\Context\TenantContext;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PayrollRunController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', PayrollRun::class);

        return PayrollRunResource::collection(
            PayrollRun::orderByDesc('period_year')->orderByDesc('period_month')->paginate(24),
        );
    }

    public function store(StorePayrollRunRequest $request): JsonResponse
    {
        $data = $request->validated();

        $run = PayrollRun::firstOrCreate(
            ['period_year' => $data['period_year'], 'period_month' => $data['period_month'], 'type' => $data['type'] ?? 'regular'],
            ['status' => 'draft', 'pay_date' => $data['pay_date'] ?? null],
        );

        return (new PayrollRunResource($run))->response()->setStatusCode($run->wasRecentlyCreated ? 201 : 200);
    }

    public function show(PayrollRun $run): PayrollRunResource
    {
        $this->authorize('view', $run);

        return new PayrollRunResource($run);
    }

    /** Kick off async calculation (FR-PAY-1). Returns 202 with the run in its current state. */
    public function calculate(PayrollRun $run, TenantContext $context): JsonResponse
    {
        $this->authorize('run', $run);

        abort_if(in_array($run->status, ['approved', 'paid', 'locked'], true), 422, 'Run is finalized.');

        CalculatePayrollRun::dispatch($context->id(), $run->period_year, $run->period_month, $run->type, $run->pay_date?->toDateString());

        return (new PayrollRunResource($run->refresh()))->response()->setStatusCode(202);
    }

    /** The run's multi-step approval chain (FR-PAY-12). */
    public function approvals(PayrollRun $run): AnonymousResourceCollection
    {
        $this->authorize('view', $run);

        return PayrollApprovalResource::collection($run->approvals()->get());
    }

    /** Act on one approval step (approve/reject). Sequential + permission-gated per step. */
    public function act(Request $request, PayrollRun $run, PayrollApproval $approval, PayrollRunService $service): AnonymousResourceCollection
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        abort_unless($request->user()->can($approval->permission), 403);

        try {
            $service->act($run, $approval, $request->user(), $data['decision'], $data['note'] ?? null);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return PayrollApprovalResource::collection($run->approvals()->get());
    }

    public function lock(PayrollRun $run): PayrollRunResource
    {
        $this->authorize('lock', $run);

        abort_unless(in_array($run->status, ['approved', 'paid'], true), 422, 'Only an approved/paid run can be locked.');
        $run->update(['status' => 'locked']);

        return new PayrollRunResource($run);
    }
}
