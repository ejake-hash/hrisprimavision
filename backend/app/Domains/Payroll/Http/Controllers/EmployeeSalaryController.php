<?php

namespace App\Domains\Payroll\Http\Controllers;

use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Http\Requests\StoreEmployeeSalaryRequest;
use App\Domains\Payroll\Http\Resources\EmployeeSalaryComponentResource;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** An employee's recurring salary assignments. Gated by payroll.configure (salary data). */
class EmployeeSalaryController extends Controller
{
    public function index(Employee $employee): AnonymousResourceCollection
    {
        $this->authorize('viewAny', SalaryComponent::class);

        $assignments = EmployeeSalaryComponent::where('employee_id', $employee->id)
            ->with('component:id,code,name,type')
            ->orderByDesc('effective_date')
            ->get();

        return EmployeeSalaryComponentResource::collection($assignments);
    }

    public function store(StoreEmployeeSalaryRequest $request, Employee $employee): JsonResponse
    {
        $assignment = EmployeeSalaryComponent::create([
            'employee_id' => $employee->id,
            ...$request->validated(),
        ]);

        return (new EmployeeSalaryComponentResource($assignment->load('component:id,code,name,type')))
            ->response()->setStatusCode(201);
    }

    public function destroy(Employee $employee, EmployeeSalaryComponent $assignment): Response
    {
        $this->authorize('create', SalaryComponent::class); // payroll.configure

        abort_unless($assignment->employee_id === $employee->id, 404);
        $assignment->delete();

        return response()->noContent();
    }
}
