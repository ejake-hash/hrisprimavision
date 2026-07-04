<?php

namespace App\Domains\Reimbursement\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReimbursementCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'requires_receipt' => $this->requires_receipt,
            'taxable' => $this->taxable,
            'max_amount' => $this->max_amount,
            'active' => $this->active,
        ];
    }
}
