<?php

namespace App\Domains\Core\Http\Controllers;

use App\Domains\Core\Models\Employee;
use App\Domains\Core\Models\EmploymentHistory;
use App\Domains\Core\Services\JobMovementService;
use App\Domains\Ess\Services\Notifier;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Job movement — mutasi / promosi / penyesuaian gaji (FR-CORE-8). */
class JobMovementController extends Controller
{
    public function __construct(
        private readonly JobMovementService $movements,
        private readonly Notifier $notifier,
    ) {}

    public function index(Request $request, Employee $employee): JsonResponse
    {
        abort_unless($request->user()->can('employee.view'), 403);

        $history = EmploymentHistory::where('employee_id', $employee->id)
            ->orderByDesc('effective_date')->orderByDesc('id')->get();

        return response()->json(['data' => $history]);
    }

    public function store(Request $request, Employee $employee): JsonResponse
    {
        abort_unless($request->user()->can('employee.update'), 403);

        $data = $request->validate([
            'effective_date' => ['required', 'date'],
            'event_type' => ['required', Rule::in(JobMovementService::EVENT_TYPES)],
            'to_position_id' => ['nullable', 'integer', Rule::exists('positions', 'id')->where('tenant_id', $request->user()->tenant_id)],
            'to_department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('tenant_id', $request->user()->tenant_id)],
            'to_base_salary' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $history = $this->movements->record(
                $employee->id,
                $data['effective_date'],
                $data['event_type'],
                $data['to_position_id'] ?? null,
                $data['to_department_id'] ?? null,
                isset($data['to_base_salary']) ? (float) $data['to_base_salary'] : null,
                $data['note'] ?? null,
            );
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        $this->notifier->toEmployee($employee->id, 'movement.recorded', 'Perubahan jabatan/gaji dicatat',
            "Efektif {$history->effective_date->toDateString()}", ['history_id' => $history->id, 'url' => '/self-service']);

        return response()->json(['data' => $history], 201);
    }
}
