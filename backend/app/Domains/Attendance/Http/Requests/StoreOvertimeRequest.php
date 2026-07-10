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
        // Time-based overtime is submitted as `hours` or `minutes` (per the tenant's
        // overtime.unit); count-based categories (per_day/leave_credit) use `quantity`.
        // At least one amount is required (enforced in withValidator).
        return [
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('tenant_id', $this->user()->tenant_id)],
            'work_date' => ['required', 'date'],
            'category' => ['nullable', 'string', 'max:32'],
            'hours' => ['nullable', 'numeric', 'min:0.5', 'max:24'],
            'minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'quantity' => ['nullable', 'numeric', 'min:0.5', 'max:31'],
            'holiday' => ['boolean'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('hours') === null && $this->input('minutes') === null && $this->input('quantity') === null) {
                $validator->errors()->add('hours', 'Isi salah satu: hours, minutes, atau quantity.');
            }
        });
    }
}
