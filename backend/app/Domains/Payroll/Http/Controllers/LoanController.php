<?php

namespace App\Domains\Payroll\Http\Controllers;

use App\Domains\Payroll\Http\Requests\StoreLoanRequest;
use App\Domains\Payroll\Http\Resources\LoanResource;
use App\Domains\Payroll\Models\EmployeeLoan;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LoanController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', EmployeeLoan::class);

        return LoanResource::collection(
            EmployeeLoan::with('employee:id,employee_number,full_name')->orderByDesc('id')->paginate(30),
        );
    }

    public function store(StoreLoanRequest $request): JsonResponse
    {
        $data = $request->validated();
        $installment = $data['installment_amount'] ?? round($data['principal'] / $data['tenor_months'], 2);

        $loan = EmployeeLoan::create([
            ...$data,
            'installment_amount' => $installment,
            'remaining_balance' => $data['principal'],
            'status' => 'pending',
        ]);

        return (new LoanResource($loan))->response()->setStatusCode(201);
    }

    /** Approve a loan → status 'active' so payroll starts deducting installments. */
    public function approve(EmployeeLoan $loan): LoanResource
    {
        $this->authorize('approve', $loan);

        abort_unless($loan->status === 'pending', 422, 'Only a pending loan can be approved.');
        $loan->update(['status' => 'active', 'approved_at' => now(), 'approved_by' => request()->user()->id]);

        return new LoanResource($loan);
    }
}
