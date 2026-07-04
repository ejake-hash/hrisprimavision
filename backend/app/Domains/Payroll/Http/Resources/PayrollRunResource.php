<?php

namespace App\Domains\Payroll\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayrollRunResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'period_year' => $this->period_year,
            'period_month' => $this->period_month,
            'type' => $this->type,
            'status' => $this->status,
            'pay_date' => $this->pay_date?->toDateString(),
            'employee_count' => $this->employee_count,
            'totals' => [
                'gross' => $this->total_gross,
                'deductions' => $this->total_deductions,
                'bpjs_employee' => $this->total_bpjs_employee,
                'bpjs_company' => $this->total_bpjs_company,
                'pph21' => $this->total_pph21,
                'net' => $this->total_net,
            ],
            'calculated_at' => $this->calculated_at?->toIso8601String(),
            'approved_at' => $this->approved_at?->toIso8601String(),
        ];
    }
}
