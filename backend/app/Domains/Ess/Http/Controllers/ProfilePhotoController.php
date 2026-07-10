<?php

namespace App\Domains\Ess\Http\Controllers;

use App\Domains\Core\Models\Employee;
use App\Domains\Core\Services\EmployeePhotoService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Self-service profile photo (FR-ESS-4). Unlike text profile changes, a photo is low-risk and
 * applied directly to the requester's own employee record — no HR approval step.
 */
class ProfilePhotoController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $employee = $this->currentEmployee($request);

        return response()->json(['data' => [
            'full_name' => $employee->full_name,
            'photo_url' => $employee->photoUrl(),
        ]]);
    }

    public function store(Request $request, EmployeePhotoService $photos): JsonResponse
    {
        $employee = $this->currentEmployee($request);
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);

        $photos->store($employee, $request->file('photo'));

        return response()->json(['data' => ['photo_url' => $employee->photoUrl()]]);
    }

    private function currentEmployee(Request $request): Employee
    {
        $id = $request->user()->employee_id;
        abort_if($id === null, 422, 'Akun tidak tertaut ke data karyawan.');

        return Employee::findOrFail($id);
    }
}
