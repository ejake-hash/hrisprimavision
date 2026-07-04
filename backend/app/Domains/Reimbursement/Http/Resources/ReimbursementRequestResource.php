<?php

namespace App\Domains\Reimbursement\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReimbursementRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'reimbursement_category_id' => $this->reimbursement_category_id,
            'expense_date' => $this->expense_date?->toDateString(),
            'amount' => $this->amount,
            'description' => $this->description,
            'pay_via_payroll' => $this->pay_via_payroll,
            'status' => $this->status,
            'employee' => $this->whenLoaded('employee', fn () => [
                'id' => $this->employee?->id,
                'employee_number' => $this->employee?->employee_number,
                'full_name' => $this->employee?->full_name,
            ]),
            'category' => $this->whenLoaded('category', fn () => [
                'id' => $this->category?->id,
                'code' => $this->category?->code,
                'name' => $this->category?->name,
            ]),
        ];
    }
}
