<?php

namespace App\Domains\Leave\Http\Controllers;

use App\Domains\Ess\Services\Notifier;
use App\Domains\Leave\Http\Requests\StoreLeaveRequestRequest;
use App\Domains\Leave\Http\Resources\LeaveRequestResource;
use App\Domains\Leave\Models\LeaveRequest;
use App\Domains\Leave\Models\LeaveType;
use App\Domains\Leave\Services\LeaveService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LeaveRequestController extends Controller
{
    public function __construct(
        private readonly LeaveService $leave,
        private readonly Notifier $notifier,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $query = LeaveRequest::with(['employee:id,employee_number,full_name', 'leaveType:id,code,name,paid']);

        // Approvers see the whole tenant; everyone else only their own requests.
        if (! $user->can('leave.view_team')) {
            abort_if($user->employee_id === null, 403);
            $query->where('employee_id', $user->employee_id);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return LeaveRequestResource::collection($query->orderByDesc('id')->paginate(30));
    }

    public function store(StoreLeaveRequestRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        // HR/approvers may file on behalf of an employee; otherwise it is the requester's own leave.
        $employeeId = ($data['employee_id'] ?? null) && ($user->can('leave.approve') || $user->can('leave.configure'))
            ? $data['employee_id']
            : $user->employee_id;

        abort_if($employeeId === null, 422, 'Akun tidak tertaut ke data karyawan.');

        $type = LeaveType::findOrFail($data['leave_type_id']);

        try {
            $leaveRequest = $this->leave->request($employeeId, $type, $data['start_date'], $data['end_date'], $data['reason'] ?? null);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        $leaveRequest->load(['employee:id,employee_number,full_name', 'leaveType:id,code,name,paid']);
        $this->notifier->toApprovers($user->tenant_id, 'leave.approve', 'leave.submitted', 'Pengajuan cuti baru',
            "{$leaveRequest->employee?->full_name} mengajukan {$leaveRequest->leaveType?->name}",
            ['request_id' => $leaveRequest->id, 'url' => '/leave']);

        return (new LeaveRequestResource($leaveRequest))->response()->setStatusCode(201);
    }

    public function approve(Request $request, LeaveRequest $leaveRequest): LeaveRequestResource
    {
        abort_unless($request->user()->can('leave.approve'), 403);

        $res = $this->act(fn () => $this->leave->approve($leaveRequest, $request->user()->id, $request->input('note')));
        $this->notifier->toEmployee($leaveRequest->employee_id, 'leave.decided', 'Cuti disetujui', null,
            ['request_id' => $leaveRequest->id, 'status' => 'approved', 'url' => '/leave']);

        return $res;
    }

    public function reject(Request $request, LeaveRequest $leaveRequest): LeaveRequestResource
    {
        abort_unless($request->user()->can('leave.approve'), 403);

        $res = $this->act(fn () => $this->leave->reject($leaveRequest, $request->user()->id, $request->input('note')));
        $this->notifier->toEmployee($leaveRequest->employee_id, 'leave.decided', 'Cuti ditolak', null,
            ['request_id' => $leaveRequest->id, 'status' => 'rejected', 'url' => '/leave']);

        return $res;
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): LeaveRequestResource
    {
        $user = $request->user();
        abort_unless($user->can('leave.approve') || $user->employee_id === $leaveRequest->employee_id, 403);

        return $this->act(fn () => $this->leave->cancel($leaveRequest, $user->id));
    }

    private function act(callable $fn): LeaveRequestResource
    {
        try {
            $result = $fn();
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return new LeaveRequestResource($result->load(['employee:id,employee_number,full_name', 'leaveType:id,code,name,paid']));
    }
}
