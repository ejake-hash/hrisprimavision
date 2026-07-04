<?php

namespace App\Domains\Core\Http\Controllers;

use App\Domains\Core\Http\Requests\StoreEmployeeRequest;
use App\Domains\Core\Http\Requests\UpdateEmployeeRequest;
use App\Domains\Core\Http\Resources\EmployeeResource;
use App\Domains\Core\Models\Employee;
use App\Domains\Core\Services\OrgTreeResolver;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class EmployeeController extends Controller
{
    public function index(Request $request, OrgTreeResolver $orgTree): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Employee::class);

        $query = Employee::query()->with(['department:id,name', 'position:id,title']);

        // Data scoping: users without tenant-wide access (managers) see only their
        // org subtree; HR/admin (employee.create) see the whole tenant.
        $user = $request->user();
        if (! $user->can('employee.create') && $user->employee_id) {
            $query->whereIn('id', $orgTree->subtreeIds($user->employee_id));
        }

        return EmployeeResource::collection(
            $query->orderByDesc('id')->cursorPaginate(20)->withQueryString(),
        );
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $employee = Employee::create($request->validated());

        return (new EmployeeResource($employee))->response()->setStatusCode(201);
    }

    public function show(Employee $employee): EmployeeResource
    {
        $this->authorize('view', $employee);

        return new EmployeeResource($employee->load(['department', 'position', 'manager']));
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): EmployeeResource
    {
        $employee->update($request->validated());

        return new EmployeeResource($employee);
    }

    public function destroy(Employee $employee): Response
    {
        $this->authorize('delete', $employee);

        $employee->delete();

        return response()->noContent();
    }
}
