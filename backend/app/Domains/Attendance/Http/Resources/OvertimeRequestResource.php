<?php

namespace App\Domains\Attendance\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OvertimeRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'work_date' => $this->work_date?->toDateString(),
            'category' => $this->category ?? 'LEMBUR',
            'hours' => $this->hours,
            'minutes' => $this->minutes,
            'quantity' => $this->quantity,
            'multiplier_units' => $this->multiplier_units,
            'holiday' => $this->holiday,
            'reason' => $this->reason,
            'status' => $this->status,
            'employee' => $this->whenLoaded('employee', fn () => [
                'id' => $this->employee?->id,
                'employee_number' => $this->employee?->employee_number,
                'full_name' => $this->employee?->full_name,
            ]),
        ];
    }
}
