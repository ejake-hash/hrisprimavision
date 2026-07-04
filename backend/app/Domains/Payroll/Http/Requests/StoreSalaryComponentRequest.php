<?php

namespace App\Domains\Payroll\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSalaryComponentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('payroll.configure');
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('salary_components', 'code')->where('tenant_id', $this->user()->tenant_id)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(['earning', 'deduction'])],
            'calc_type' => ['nullable', Rule::in(['fixed', 'variable', 'formula'])],
            'taxable' => ['boolean'],
            'is_bpjs_base' => ['boolean'],
            'proratable' => ['boolean'],
            'formula' => ['nullable', 'string'],
            'active' => ['boolean'],
        ];
    }
}
