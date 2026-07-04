<?php

namespace App\Domains\Payroll\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeSalaryComponentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'salary_component_id' => $this->salary_component_id,
            'amount' => $this->amount,
            'effective_date' => $this->effective_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'component' => $this->whenLoaded('component', fn () => [
                'id' => $this->component?->id,
                'code' => $this->component?->code,
                'name' => $this->component?->name,
                'type' => $this->component?->type,
            ]),
        ];
    }
}
