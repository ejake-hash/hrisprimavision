<?php

namespace App\Domains\Payroll\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeSalaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('payroll.configure');
    }

    public function rules(): array
    {
        return [
            'salary_component_id' => ['required', 'integer', Rule::exists('salary_components', 'id')->where('tenant_id', $this->user()->tenant_id)],
            'amount' => ['required', 'numeric', 'min:0'],
            'effective_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
        ];
    }
}
