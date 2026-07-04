<?php

namespace App\Domains\Identity\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('user.manage');
    }

    public function rules(): array
    {
        $tenantId = $this->user()->tenant_id;
        $userId = $this->route('user')->id;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => [
                'sometimes', 'email', 'max:255',
                Rule::unique('users', 'email')->where('tenant_id', $tenantId)->ignore($userId),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'employee_id' => [
                'nullable', 'integer',
                Rule::exists('employees', 'id')->whereNull('deleted_at'),
                Rule::unique('users', 'employee_id')->where('tenant_id', $tenantId)->ignore($userId),
            ],
            'status' => ['sometimes', Rule::in(['active', 'invited', 'disabled'])],
        ];
    }
}
