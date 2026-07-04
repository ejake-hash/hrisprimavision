<?php

namespace App\Domains\Payroll\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalaryComponentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'type' => $this->type,
            'calc_type' => $this->calc_type,
            'taxable' => $this->taxable,
            'is_bpjs_base' => $this->is_bpjs_base,
            'proratable' => $this->proratable,
            'formula' => $this->formula,
            'active' => $this->active,
        ];
    }
}
