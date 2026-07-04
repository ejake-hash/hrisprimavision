<?php

namespace App\Domains\Warehouse\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('warehouse.manage');
    }

    public function rules(): array
    {
        $id = $this->route('category')->id;

        return [
            'code' => ['sometimes', 'string', 'max:50', Rule::unique('item_categories', 'code')->where('tenant_id', $this->user()->tenant_id)->ignore($id)],
            'name' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
