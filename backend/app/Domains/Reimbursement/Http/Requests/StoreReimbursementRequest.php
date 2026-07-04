<?php

namespace App\Domains\Reimbursement\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReimbursementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('reimbursement.request') || $this->user()->can('reimbursement.approve');
    }

    public function rules(): array
    {
        return [
            'reimbursement_category_id' => ['required', 'integer', Rule::exists('reimbursement_categories', 'id')->where('tenant_id', $this->user()->tenant_id)],
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')->where('tenant_id', $this->user()->tenant_id)],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
            'receipt_path' => ['nullable', 'string', 'max:255'],
            'pay_via_payroll' => ['boolean'],
        ];
    }
}
