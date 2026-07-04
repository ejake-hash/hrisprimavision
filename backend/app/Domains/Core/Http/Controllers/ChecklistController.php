<?php

namespace App\Domains\Core\Http\Controllers;

use App\Domains\Core\Models\Employee;
use App\Domains\Core\Models\EmployeeChecklistItem;
use App\Domains\Core\Services\ChecklistService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Onboarding / offboarding checklists (FR-CORE-7, FR-CORE-9). */
class ChecklistController extends Controller
{
    public function __construct(private readonly ChecklistService $service) {}

    public function index(Request $request, Employee $employee): JsonResponse
    {
        abort_unless($request->user()->can('employee.view'), 403);

        $query = EmployeeChecklistItem::where('employee_id', $employee->id)->orderBy('type')->orderBy('position');
        if ($type = $request->query('type')) {
            $query->where('type', $type);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function start(Request $request, Employee $employee): JsonResponse
    {
        abort_unless($request->user()->can('employee.update'), 403);

        $type = $request->validate(['type' => ['required', Rule::in(['onboarding', 'offboarding'])]])['type'];

        try {
            $items = $this->service->start($employee->id, $type);
        } catch (\RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json(['data' => $items], 201);
    }

    public function toggle(Request $request, EmployeeChecklistItem $checklistItem): JsonResponse
    {
        abort_unless($request->user()->can('employee.update'), 403);

        $done = $request->validate(['is_done' => ['required', 'boolean']])['is_done'];
        $item = $this->service->toggle($checklistItem, $done, $request->user()->id);

        return response()->json(['data' => $item]);
    }
}
