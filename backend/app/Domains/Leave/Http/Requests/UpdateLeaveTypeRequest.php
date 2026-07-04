<?php

namespace App\Domains\Leave\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLeaveTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('leave.configure');
    }

    public function rules(): array
    {
        $id = $this->route('leave_type')->id ?? null;

        return [
            'code' => ['sometimes', 'string', 'max:50', Rule::unique('leave_types', 'code')->where('tenant_id', $this->user()->tenant_id)->ignore($id)],
            'name' => ['sometimes', 'string', 'max:255'],
            'default_quota_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'paid' => ['boolean'],
            'requires_approval' => ['boolean'],
            'active' => ['boolean'],
        ];
    }
}
