<?php

namespace App\Domains\Reimbursement\Http\Controllers;

use App\Domains\Ess\Services\Notifier;
use App\Domains\Reimbursement\Http\Requests\StoreReimbursementRequest;
use App\Domains\Reimbursement\Http\Resources\ReimbursementRequestResource;
use App\Domains\Reimbursement\Models\ReimbursementCategory;
use App\Domains\Reimbursement\Models\ReimbursementRequest;
use App\Domains\Reimbursement\Services\ReimbursementService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReimbursementController extends Controller
{
    public function __construct(
        private readonly ReimbursementService $service,
        private readonly Notifier $notifier,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $query = ReimbursementRequest::with(['employee:id,employee_number,full_name', 'category:id,code,name']);

        if (! $user->can('reimbursement.approve') && ! $user->can('reimbursement.pay')) {
            abort_if($user->employee_id === null, 403);
            $query->where('employee_id', $user->employee_id);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return ReimbursementRequestResource::collection($query->orderByDesc('id')->paginate(30));
    }

    public function store(StoreReimbursementRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $employeeId = ($data['employee_id'] ?? null) && $user->can('reimbursement.approve')
            ? $data['employee_id']
            : $user->employee_id;
        abort_if($employeeId === null, 422, 'Akun tidak tertaut ke data karyawan.');

        $category = ReimbursementCategory::findOrFail($data['reimbursement_category_id']);

        try {
            $claim = $this->service->request($employeeId, $category, $data['expense_date'], (float) $data['amount'], $data['description'] ?? null, (bool) ($data['pay_via_payroll'] ?? true), $data['receipt_path'] ?? null);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        $claim->load(['employee:id,employee_number,full_name', 'category:id,code,name']);
        $this->notifier->toApprovers($user->tenant_id, 'reimbursement.approve', 'reimbursement.submitted', 'Klaim reimburse baru',
            "{$claim->employee?->full_name}: {$claim->category?->name}",
            ['request_id' => $claim->id, 'url' => '/reimbursement']);

        return (new ReimbursementRequestResource($claim))->response()->setStatusCode(201);
    }

    public function approve(Request $request, ReimbursementRequest $reimbursementRequest): ReimbursementRequestResource
    {
        abort_unless($request->user()->can('reimbursement.approve'), 403);

        $res = $this->act(fn () => $this->service->approve($reimbursementRequest, $request->user()->id, $request->input('note')));
        $this->notifier->toEmployee($reimbursementRequest->employee_id, 'reimbursement.decided', 'Klaim disetujui', null,
            ['request_id' => $reimbursementRequest->id, 'status' => 'approved', 'url' => '/reimbursement']);

        return $res;
    }

    public function reject(Request $request, ReimbursementRequest $reimbursementRequest): ReimbursementRequestResource
    {
        abort_unless($request->user()->can('reimbursement.approve'), 403);

        $res = $this->act(fn () => $this->service->reject($reimbursementRequest, $request->user()->id, $request->input('note')));
        $this->notifier->toEmployee($reimbursementRequest->employee_id, 'reimbursement.decided', 'Klaim ditolak', null,
            ['request_id' => $reimbursementRequest->id, 'status' => 'rejected', 'url' => '/reimbursement']);

        return $res;
    }

    public function pay(Request $request, ReimbursementRequest $reimbursementRequest): ReimbursementRequestResource
    {
        abort_unless($request->user()->can('reimbursement.pay'), 403);

        return $this->act(fn () => $this->service->markPaid($reimbursementRequest));
    }

    private function act(callable $fn): ReimbursementRequestResource
    {
        try {
            $result = $fn();
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return new ReimbursementRequestResource($result->load(['employee:id,employee_number,full_name', 'category:id,code,name']));
    }
}
