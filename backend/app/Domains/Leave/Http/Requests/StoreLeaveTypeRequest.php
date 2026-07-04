<?php

namespace App\Domains\Leave\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeaveTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('leave.configure');
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('leave_types', 'code')->where('tenant_id', $this->user()->tenant_id)],
            'name' => ['required', 'string', 'max:255'],
            'default_quota_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'paid' => ['boolean'],
            'requires_approval' => ['boolean'],
            'active' => ['boolean'],
        ];
    }
}
