<?php

namespace App\Domains\Warehouse\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('warehouse.manage');
    }

    public function rules(): array
    {
        $id = $this->route('item')->id;

        return [
            'item_category_id' => ['sometimes', 'nullable', 'integer', Rule::exists('item_categories', 'id')->whereNull('deleted_at')],
            'code' => ['sometimes', 'string', 'max:50', Rule::unique('items', 'code')->where('tenant_id', $this->user()->tenant_id)->ignore($id)],
            'name' => ['sometimes', 'string', 'max:255'],
            'unit' => ['sometimes', 'nullable', 'string', 'max:20'],
            'min_stock' => ['sometimes', 'numeric', 'min:0'],
            'type' => ['sometimes', Rule::in(['consumable', 'asset'])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
