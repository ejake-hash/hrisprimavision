<?php

namespace App\Domains\Payroll\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'reference' => $this->reference,
            'principal' => $this->principal,
            'installment_amount' => $this->installment_amount,
            'tenor_months' => $this->tenor_months,
            'installments_paid' => $this->installments_paid,
            'remaining_balance' => $this->remaining_balance,
            'status' => $this->status,
            'start_year' => $this->start_year,
            'start_month' => $this->start_month,
            'employee' => $this->whenLoaded('employee', fn () => [
                'id' => $this->employee?->id,
                'employee_number' => $this->employee?->employee_number,
                'full_name' => $this->employee?->full_name,
            ]),
        ];
    }
}
