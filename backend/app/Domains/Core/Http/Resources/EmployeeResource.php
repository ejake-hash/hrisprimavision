<?php

namespace App\Domains\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // NIK/NPWP are sensitive PII — only exposed to users who may see sensitive data.
        $sensitive = (bool) $request->user()?->can('employee.view_salary');

        return [
            'id' => $this->id,
            'employee_number' => $this->employee_number,
            'fingerprint_id' => $this->fingerprint_id,
            'full_name' => $this->full_name,
            'photo_url' => $this->photoUrl(),
            'email' => $this->email,
            'phone' => $this->phone,
            'gender' => $this->gender,
            'birth_place' => $this->birth_place,
            'birth_date' => $this->birth_date?->toDateString(),
            'ptkp_status' => $this->ptkp_status,
            'branch_id' => $this->branch_id,
            'department_id' => $this->department_id,
            'position_id' => $this->position_id,
            'manager_id' => $this->manager_id,
            'department' => $this->whenLoaded('department', fn () => [
                'id' => $this->department?->id,
                'name' => $this->department?->name,
            ]),
            'position' => $this->whenLoaded('position', fn () => [
                'id' => $this->position?->id,
                'title' => $this->position?->title,
            ]),
            'manager' => $this->whenLoaded('manager', fn () => $this->manager ? [
                'id' => $this->manager->id,
                'full_name' => $this->manager->full_name,
            ] : null),
            'join_date' => $this->join_date?->toDateString(),
            'employment_status' => $this->employment_status,
            'status' => $this->status,
            'custom_fields' => $this->custom_fields,
            'nik' => $this->when($sensitive, fn () => $this->nik),
            'npwp' => $this->when($sensitive, fn () => $this->npwp),
        ];
    }
}
