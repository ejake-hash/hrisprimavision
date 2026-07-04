<?php

namespace App\Domains\Attendance\Http\Controllers;

use App\Domains\Attendance\Http\Requests\StoreOvertimeRequest;
use App\Domains\Attendance\Http\Resources\OvertimeRequestResource;
use App\Domains\Attendance\Models\OvertimeRequest;
use App\Domains\Attendance\Services\OvertimeService;
use App\Domains\Ess\Services\Notifier;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OvertimeController extends Controller
{
    public function __construct(
        private readonly OvertimeService $overtime,
        private readonly Notifier $notifier,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $query = OvertimeRequest::with('employee:id,employee_number,full_name');

        if (! $user->can('overtime.approve')) {
            abort_if($user->employee_id === null, 403);
            $query->where('employee_id', $user->employee_id);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return OvertimeRequestResource::collection($query->orderByDesc('work_date')->paginate(30));
    }

    public function store(StoreOvertimeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $employeeId = ($data['employee_id'] ?? null) && $user->can('overtime.approve')
            ? $data['employee_id']
            : $user->employee_id;
        abort_if($employeeId === null, 422, 'Akun tidak tertaut ke data karyawan.');

        try {
            $ot = $this->overtime->request($employeeId, $data['work_date'], (float) $data['hours'], (bool) ($data['holiday'] ?? false), $data['reason'] ?? null);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        $ot->load('employee:id,employee_number,full_name');
        $this->notifier->toApprovers($user->tenant_id, 'overtime.approve', 'overtime.submitted', 'Pengajuan lembur baru',
            "{$ot->employee?->full_name}: lembur {$ot->work_date?->toDateString()}",
            ['request_id' => $ot->id, 'url' => '/attendance']);

        return (new OvertimeRequestResource($ot))->response()->setStatusCode(201);
    }

    public function act(Request $request, OvertimeRequest $overtimeRequest): OvertimeRequestResource
    {
        abort_unless($request->user()->can('overtime.approve'), 403);
        $decision = $request->validate(['decision' => ['required', 'in:approved,rejected']])['decision'];

        try {
            $ot = $this->overtime->act($overtimeRequest, $decision, $request->user()->id);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        $this->notifier->toEmployee($overtimeRequest->employee_id, 'overtime.decided',
            $decision === 'approved' ? 'Lembur disetujui' : 'Lembur ditolak', null,
            ['request_id' => $overtimeRequest->id, 'status' => $decision, 'url' => '/attendance']);

        return new OvertimeRequestResource($ot->load('employee:id,employee_number,full_name'));
    }
}
