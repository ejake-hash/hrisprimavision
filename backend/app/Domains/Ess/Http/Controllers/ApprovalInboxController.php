<?php

namespace App\Domains\Ess\Http\Controllers;

use App\Domains\Attendance\Models\OvertimeRequest;
use App\Domains\Attendance\Models\RosterPeriod;
use App\Domains\Leave\Models\LeaveRequest;
use App\Domains\Reimbursement\Models\ReimbursementRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Manager Self-Service unified approvals inbox (FR-ESS-6): every pending request the signed-in
 * user is allowed to act on — leave, overtime, reimbursement — in one feed. Actions reuse each
 * module's existing approve/reject endpoints (returned as `endpoint`).
 */
class ApprovalInboxController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = collect();

        if ($user->can('leave.approve')) {
            $items = $items->concat(
                LeaveRequest::with(['employee:id,employee_number,full_name', 'leaveType:id,code,name'])
                    ->where('status', 'pending')->orderByDesc('id')->get()
                    ->map(fn (LeaveRequest $r) => [
                        'module' => 'leave',
                        'id' => $r->id,
                        'employee' => $this->employee($r->employee),
                        'summary' => ($r->leaveType?->name ?? 'Cuti').': '.$r->start_date?->toDateString().' → '.$r->end_date?->toDateString(),
                        'created_at' => $r->created_at?->toIso8601String(),
                        'endpoint' => "/leave/requests/{$r->id}",
                    ])
            );
        }

        if ($user->can('overtime.approve')) {
            $items = $items->concat(
                OvertimeRequest::with('employee:id,employee_number,full_name')
                    ->where('status', 'pending')->orderByDesc('id')->get()
                    ->map(fn (OvertimeRequest $r) => [
                        'module' => 'overtime',
                        'id' => $r->id,
                        'employee' => $this->employee($r->employee),
                        'summary' => 'Lembur '.$r->work_date?->toDateString().' — '.$r->hours.' jam',
                        'created_at' => $r->created_at?->toIso8601String(),
                        'endpoint' => "/overtime/{$r->id}",
                    ])
            );
        }

        if ($user->can('roster.approve')) {
            $items = $items->concat(
                RosterPeriod::with('department:id,name')->withCount('assignments')
                    ->where('status', RosterPeriod::SUBMITTED)->orderByDesc('id')->get()
                    ->map(fn (RosterPeriod $p) => [
                        'module' => 'roster',
                        'id' => $p->id,
                        'employee' => null,
                        'summary' => 'Jadwal shift '.($p->department?->name ?? 'Departemen').' — '
                            .$this->monthLabel($p).' ('.$p->assignments_count.' entri)',
                        'created_at' => $p->submitted_at?->toIso8601String() ?? $p->created_at?->toIso8601String(),
                        'endpoint' => "/attendance/roster-periods/{$p->id}",
                    ])
            );
        }

        if ($user->can('reimbursement.approve')) {
            $items = $items->concat(
                ReimbursementRequest::with(['employee:id,employee_number,full_name', 'category:id,code,name'])
                    ->where('status', 'pending')->orderByDesc('id')->get()
                    ->map(fn (ReimbursementRequest $r) => [
                        'module' => 'reimbursement',
                        'id' => $r->id,
                        'employee' => $this->employee($r->employee),
                        'summary' => ($r->category?->name ?? 'Klaim').': Rp '.number_format((float) $r->amount, 0, ',', '.'),
                        'created_at' => $r->created_at?->toIso8601String(),
                        'endpoint' => "/reimbursement/requests/{$r->id}",
                    ])
            );
        }

        return response()->json([
            'data' => $items->sortByDesc('created_at')->values(),
            'meta' => ['total' => $items->count()],
        ]);
    }

    private function employee($employee): ?array
    {
        return $employee ? [
            'id' => $employee->id,
            'employee_number' => $employee->employee_number,
            'full_name' => $employee->full_name,
        ] : null;
    }

    private function monthLabel(RosterPeriod $period): string
    {
        $names = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return ($names[$period->month] ?? $period->month)." {$period->year}";
    }
}
