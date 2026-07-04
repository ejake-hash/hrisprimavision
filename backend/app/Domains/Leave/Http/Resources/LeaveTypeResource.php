<?php

namespace App\Domains\Leave\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaveTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'default_quota_days' => $this->default_quota_days,
            'paid' => $this->paid,
            'requires_approval' => $this->requires_approval,
            'active' => $this->active,
        ];
    }
}
