<?php

namespace App\Domains\Warehouse\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IssueItemRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('warehouse.manage');
    }

    public function rules(): array
    {
        return [
            'issues' => ['required', 'array', 'min:1'],
            'issues.*.line_id' => ['required', 'integer'],
            'issues.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
