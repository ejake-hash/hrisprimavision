<?php

namespace App\Domains\Ess\Http\Controllers;

use App\Domains\Ess\Models\ProfileChangeRequest;
use App\Domains\Ess\Services\Notifier;
use App\Domains\Ess\Services\ProfileChangeService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Employee self-service profile changes (FR-ESS-4). Employees submit changes to their own contact
 * fields; HR (employee.update) approves to apply them.
 */
class ProfileChangeController extends Controller
{
    public function __construct(
        private readonly ProfileChangeService $service,
        private readonly Notifier $notifier,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = ProfileChangeRequest::with('employee:id,employee_number,full_name');

        // HR sees all; everyone else only their own submissions.
        if (! $user->can('employee.update')) {
            abort_if($user->employee_id === null, 403);
            $query->where('employee_id', $user->employee_id);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json(['data' => $query->orderByDesc('id')->paginate(30)]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        // HR may file on behalf of an employee; otherwise it is the requester's own profile.
        $employeeId = $request->input('employee_id') && $user->can('employee.update')
            ? (int) $request->input('employee_id')
            : $user->employee_id;
        abort_if($employeeId === null, 422, 'Akun tidak tertaut ke data karyawan.');

        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'almamater' => ['nullable', 'string', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:255'],
            'tiktok' => ['nullable', 'string', 'max:255'],
            'employee_id' => ['nullable', 'integer'],
        ]);

        try {
            $pcr = $this->service->request($employeeId, $data, $user->id);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        $this->notifier->toApprovers($user->tenant_id, 'employee.update', 'profile.submitted', 'Pengajuan ubah data',
            'Permintaan perubahan data pribadi menunggu persetujuan', ['request_id' => $pcr->id, 'url' => '/self-service']);

        return response()->json(['data' => $pcr->load('employee:id,employee_number,full_name')], 201);
    }

    public function approve(Request $request, ProfileChangeRequest $profileChangeRequest): JsonResponse
    {
        abort_unless($request->user()->can('employee.update'), 403);

        return $this->act($request, $profileChangeRequest, 'approve');
    }

    public function reject(Request $request, ProfileChangeRequest $profileChangeRequest): JsonResponse
    {
        abort_unless($request->user()->can('employee.update'), 403);

        return $this->act($request, $profileChangeRequest, 'reject');
    }

    private function act(Request $request, ProfileChangeRequest $pcr, string $action): JsonResponse
    {
        try {
            $result = $this->service->{$action}($pcr, $request->user()->id, $request->input('note'));
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        $this->notifier->toEmployee($pcr->employee_id, 'profile.decided',
            $action === 'approve' ? 'Perubahan data disetujui' : 'Perubahan data ditolak', null,
            ['request_id' => $pcr->id, 'status' => $result->status, 'url' => '/self-service']);

        return response()->json(['data' => $result->load('employee:id,employee_number,full_name')]);
    }
}
