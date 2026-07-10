<?php

namespace App\Domains\Attendance\Http\Controllers;

use App\Domains\Attendance\Models\RosterPeriod;
use App\Domains\Attendance\Models\Shift;
use App\Domains\Attendance\Models\ShiftAssignment;
use App\Domains\Attendance\Services\RosterPeriodService;
use App\Domains\Attendance\Support\RosterAccess;
use App\Domains\Core\Models\Employee;
use App\Domains\Ess\Services\Notifier;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Monthly shift-roster proposals (FR-ATT-8 extension). A unit/section head with
 * roster.propose drafts and submits a department's month; a director with
 * roster.approve approves it (HR holds roster.view_any for read-all + notice).
 * Proposers are scoped to their own department subtree via RosterAccess.
 */
class RosterPeriodController extends Controller
{
    public function __construct(
        private readonly RosterPeriodService $service,
        private readonly RosterAccess $access,
        private readonly Notifier $notifier,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->canManage($user) || $user->can('roster.approve'), 403);

        $query = RosterPeriod::with('department:id,name')
            ->withCount('assignments')
            ->orderByDesc('year')->orderByDesc('month');

        $allowed = $this->access->allowedDepartmentIds($user);
        if ($allowed !== null) {
            $query->whereIn('department_id', $allowed ?: [-1]);
        }

        foreach (['year', 'month', 'status', 'department_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->query($filter));
            }
        }

        return response()->json(['data' => $query->get()->map(fn (RosterPeriod $p) => $this->summary($p))]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->canManage($user), 403);

        $data = $request->validate([
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')->where('tenant_id', $user->tenant_id)],
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        abort_unless($this->access->canAccessDepartment($user, (int) $data['department_id']), 403, 'Anda tidak berwenang atas departemen ini.');

        $period = $this->service->draftFor((int) $data['department_id'], (int) $data['year'], (int) $data['month']);

        return response()->json(['data' => $this->detail($period)], $period->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Request $request, RosterPeriod $rosterPeriod): JsonResponse
    {
        $this->authorizeView($request, $rosterPeriod);

        return response()->json(['data' => $this->detail($rosterPeriod)]);
    }

    public function assign(Request $request, RosterPeriod $rosterPeriod): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->canManage($user), 403);
        abort_unless($this->access->canAccessDepartment($user, (int) $rosterPeriod->department_id), 403);

        $data = $request->validate([
            'shift_id' => ['required', 'integer', Rule::exists('shifts', 'id')->where('tenant_id', $user->tenant_id)],
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['integer', Rule::exists('employees', 'id')->where('tenant_id', $user->tenant_id)],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        // Every employee must belong to the period's own department.
        $outsiders = Employee::whereIn('id', $data['employee_ids'])
            ->where(fn ($q) => $q->where('department_id', '!=', $rosterPeriod->department_id)->orWhereNull('department_id'))
            ->count();
        abort_if($outsiders > 0, 422, 'Semua karyawan harus berada di departemen periode ini.');

        try {
            $count = $this->service->assign(
                $rosterPeriod,
                Shift::findOrFail($data['shift_id']),
                $data['employee_ids'],
                $data['from'],
                $data['to'],
            );
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['data' => $this->detail($rosterPeriod->refresh()), 'meta' => ['assigned' => $count]], 201);
    }

    public function removeAssignment(Request $request, RosterPeriod $rosterPeriod, ShiftAssignment $assignment): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->canManage($user), 403);
        abort_unless($this->access->canAccessDepartment($user, (int) $rosterPeriod->department_id), 403);
        abort_unless((int) $assignment->roster_period_id === (int) $rosterPeriod->id, 404);
        abort_unless($rosterPeriod->isEditable(), 422, 'Periode ini tidak bisa diubah.');

        $assignment->delete();

        return response()->json(['data' => $this->detail($rosterPeriod->refresh())]);
    }

    public function submit(Request $request, RosterPeriod $rosterPeriod): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->canManage($user), 403);
        abort_unless($this->access->canAccessDepartment($user, (int) $rosterPeriod->department_id), 403);

        try {
            $period = $this->service->submit($rosterPeriod, $user->id);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        $period->loadMissing('department:id,name');
        $label = "{$period->department?->name} — {$this->monthLabel($period)}";

        // Director acts; HR is kept in the loop (read-all).
        $this->notifier->toApprovers($user->tenant_id, 'roster.approve', 'roster.submitted', 'Pengajuan jadwal shift',
            $label, ['period_id' => $period->id, 'url' => '/approvals']);
        $this->notifier->toApprovers($user->tenant_id, 'roster.view_any', 'roster.submitted', 'Pengajuan jadwal shift',
            $label, ['period_id' => $period->id, 'url' => '/attendance/shifts']);

        return response()->json(['data' => $this->detail($period)]);
    }

    public function act(Request $request, RosterPeriod $rosterPeriod): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->can('roster.approve'), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $period = $this->service->act($rosterPeriod, $data['decision'], $user->id, $data['note'] ?? null);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        $period->loadMissing('department:id,name');
        if ($period->submitted_by) {
            $this->notifier->send((int) $period->submitted_by, 'roster.decided',
                $data['decision'] === 'approved' ? 'Jadwal shift disetujui' : 'Jadwal shift ditolak',
                "{$period->department?->name} — {$this->monthLabel($period)}",
                ['period_id' => $period->id, 'status' => $data['decision'], 'url' => '/attendance/shifts']);
        }

        return response()->json(['data' => $this->detail($period)]);
    }

    private function canManage($user): bool
    {
        return $user->can('roster.propose') || $user->can('roster.view_any');
    }

    private function authorizeView(Request $request, RosterPeriod $period): void
    {
        $user = $request->user();
        abort_unless($this->canManage($user) || $user->can('roster.approve'), 403);
        if (! $user->can('roster.view_any') && ! $user->can('roster.approve')) {
            abort_unless($this->access->canAccessDepartment($user, (int) $period->department_id), 403);
        }
    }

    private function summary(RosterPeriod $period): array
    {
        return [
            'id' => $period->id,
            'department_id' => $period->department_id,
            'department' => $period->department ? ['id' => $period->department->id, 'name' => $period->department->name] : null,
            'year' => $period->year,
            'month' => $period->month,
            'status' => $period->status,
            'note' => $period->note,
            'assignments_count' => $period->assignments_count ?? $period->assignments()->count(),
            'submitted_at' => $period->submitted_at?->toIso8601String(),
            'decided_at' => $period->decided_at?->toIso8601String(),
        ];
    }

    private function detail(RosterPeriod $period): array
    {
        $period->load([
            'department:id,name',
            'assignments' => fn ($q) => $q->orderBy('work_date'),
            'assignments.employee:id,employee_number,full_name',
            'assignments.shift:id,name,start_time,end_time',
        ]);

        return array_merge($this->summary($period), [
            'assignments' => $period->assignments->map(fn (ShiftAssignment $a) => [
                'id' => $a->id,
                'work_date' => $a->work_date?->toDateString(),
                'employee' => $a->employee ? ['id' => $a->employee->id, 'full_name' => $a->employee->full_name] : null,
                'shift' => $a->shift ? [
                    'id' => $a->shift->id,
                    'name' => $a->shift->name,
                    'start_time' => $a->shift->start_time,
                    'end_time' => $a->shift->end_time,
                ] : null,
            ])->values(),
        ]);
    }

    private function monthLabel(RosterPeriod $period): string
    {
        $names = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return ($names[$period->month] ?? $period->month)." {$period->year}";
    }
}
