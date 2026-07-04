<?php

namespace App\Domains\Warehouse\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWarehouseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('warehouse.manage');
    }

    public function rules(): array
    {
        $id = $this->route('warehouse')->id;

        return [
            'code' => ['sometimes', 'string', 'max:50', Rule::unique('warehouses', 'code')->where('tenant_id', $this->user()->tenant_id)->ignore($id)],
            'name' => ['sometimes', 'string', 'max:255'],
            'location' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
