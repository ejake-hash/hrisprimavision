<?php

namespace App\Domains\Payroll\Http\Controllers;

use App\Domains\Payroll\Http\Requests\StoreSalaryComponentRequest;
use App\Domains\Payroll\Http\Requests\UpdateSalaryComponentRequest;
use App\Domains\Payroll\Http\Resources\SalaryComponentResource;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class SalaryComponentController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', SalaryComponent::class);

        return SalaryComponentResource::collection(
            SalaryComponent::orderBy('type')->orderBy('code')->get(),
        );
    }

    public function store(StoreSalaryComponentRequest $request): JsonResponse
    {
        $component = SalaryComponent::create($request->validated());

        return (new SalaryComponentResource($component))->response()->setStatusCode(201);
    }

    public function show(SalaryComponent $salaryComponent): SalaryComponentResource
    {
        $this->authorize('view', $salaryComponent);

        return new SalaryComponentResource($salaryComponent);
    }

    public function update(UpdateSalaryComponentRequest $request, SalaryComponent $salaryComponent): SalaryComponentResource
    {
        $salaryComponent->update($request->validated());

        return new SalaryComponentResource($salaryComponent);
    }

    public function destroy(SalaryComponent $salaryComponent): Response
    {
        $this->authorize('delete', $salaryComponent);

        $salaryComponent->delete();

        return response()->noContent();
    }
}
