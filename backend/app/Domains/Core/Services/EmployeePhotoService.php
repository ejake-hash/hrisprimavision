<?php

namespace App\Domains\Core\Services;

use App\Domains\Core\Models\Employee;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores an employee profile photo on the public disk and points the employee at it.
 * Shared by HR (employee form) and self-service uploads so both behave identically.
 */
class EmployeePhotoService
{
    public function store(Employee $employee, UploadedFile $file): Employee
    {
        // Replace any previous photo so we don't leave orphaned files on disk.
        if ($employee->photo_path && Storage::disk('public')->exists($employee->photo_path)) {
            Storage::disk('public')->delete($employee->photo_path);
        }

        $employee->photo_path = $file->store('employee-photos', 'public');
        $employee->save();

        return $employee;
    }
}
