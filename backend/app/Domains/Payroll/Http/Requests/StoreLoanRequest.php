<?php

namespace App\Domains\Payroll\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('loan.request') || $this->user()->can('loan.approve');
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('tenant_id', $this->user()->tenant_id)],
            'reference' => ['nullable', 'string', 'max:100'],
            'principal' => ['required', 'numeric', 'min:1'],
            'installment_amount' => ['nullable', 'numeric', 'min:1'],
            'tenor_months' => ['required', 'integer', 'min:1', 'max:120'],
            'start_year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'start_month' => ['required', 'integer', 'min:1', 'max:12'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
