<?php

namespace App\Domains\Payroll\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayrollApprovalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sequence' => $this->sequence,
            'stage' => $this->stage,
            'permission' => $this->permission,
            'status' => $this->status,
            'acted_by' => $this->acted_by,
            'acted_at' => $this->acted_at?->toIso8601String(),
            'note' => $this->note,
            'can_act' => (bool) $request->user()?->can($this->permission),
        ];
    }
}
