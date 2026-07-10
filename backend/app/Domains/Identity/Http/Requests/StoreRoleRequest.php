<?php

namespace App\Domains\Identity\Http\Requests;

use App\Domains\Identity\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('role.manage');
    }

    public function rules(): array
    {
        $tenantId = $this->user()->tenant_id;

        return [
            'name' => [
                'required', 'string', 'max:50', 'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('roles', 'name')->where('tenant_id', $tenantId),
            ],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::in(Permissions::ALL)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Nama peran hanya boleh huruf kecil, angka, dan underscore (mis. finance_lead).',
        ];
    }
}
