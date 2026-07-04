<?php

namespace App\Domains\Payroll\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayslipResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payroll_run_id' => $this->payroll_run_id,
            'employee' => $this->whenLoaded('employee', fn () => [
                'id' => $this->employee?->id,
                'employee_number' => $this->employee?->employee_number,
                'full_name' => $this->employee?->full_name,
            ]),
            'ptkp_status' => $this->ptkp_status,
            'ter_category' => $this->ter_category,
            'gross' => $this->gross,
            'taxable_gross' => $this->taxable_gross,
            'bpjs_base' => $this->bpjs_base,
            'biaya_jabatan' => $this->biaya_jabatan,
            'bpjs_employee' => $this->bpjs_employee,
            'bpjs_company' => $this->bpjs_company,
            'pph21' => $this->pph21,
            'other_deductions' => $this->other_deductions,
            'net' => $this->net,
            'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($l) => [
                'category' => $l->category,
                'code' => $l->code,
                'name' => $l->name,
                'amount' => $l->amount,
            ])),
            'breakdown' => $this->when($request->user()?->can('payroll.view'), $this->breakdown),
        ];
    }
}
