<?php

namespace App\Domains\Core\Http\Requests;

use App\Domains\Tenancy\Support\Settings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('employee.update');
    }

    public function rules(): array
    {
        $employeeId = $this->route('employee')?->id;

        return [
            'employee_number' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('employees', 'employee_number')->ignore($employeeId)],
            'fingerprint_id' => ['nullable', 'string', 'max:32', Rule::unique('employees', 'fingerprint_id')->ignore($employeeId)],
            'full_name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'gender' => ['nullable', Rule::in(['M', 'F'])],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'nik' => ['nullable', 'string', 'size:16'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'ptkp_status' => ['nullable', Rule::in(['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'])],
            'marital_status' => ['nullable', 'string', 'max:50'],
            'religion' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'branch_id' => ['nullable', 'integer', Rule::exists('company_branches', 'id')],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'position_id' => ['nullable', 'integer', Rule::exists('positions', 'id')],
            'manager_id' => ['nullable', 'integer', Rule::exists('employees', 'id')],
            'join_date' => ['sometimes', 'required', 'date'],
            'employment_status' => ['nullable', Rule::in((array) app(Settings::class)->get('employee.employment_statuses'))],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'custom_fields' => ['nullable', 'array'],
        ];
    }
}
