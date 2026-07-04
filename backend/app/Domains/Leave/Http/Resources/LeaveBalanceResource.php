<?php

namespace App\Domains\Leave\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaveBalanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'leave_type_id' => $this->leave_type_id,
            'year' => $this->year,
            'entitled' => $this->entitled,
            'taken' => $this->taken,
            'pending' => $this->pending,
            'available' => number_format($this->available(), 2, '.', ''),
            'leave_type' => $this->whenLoaded('leaveType', fn () => [
                'id' => $this->leaveType?->id,
                'code' => $this->leaveType?->code,
                'name' => $this->leaveType?->name,
                'paid' => $this->leaveType?->paid,
            ]),
        ];
    }
}
