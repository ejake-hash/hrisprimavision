<?php

namespace App\Domains\Attendance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOvertimeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('overtime.request') || $this->user()->can('overtime.approve');
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('tenant_id', $this->user()->tenant_id)],
            'work_date' => ['required', 'date'],
            'hours' => ['required', 'numeric', 'min:0.5', 'max:12'],
            'holiday' => ['boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
