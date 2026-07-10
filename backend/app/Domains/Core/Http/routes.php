<?php

use App\Domains\Core\Http\Controllers\BranchController;
use App\Domains\Core\Http\Controllers\ChecklistController;
use App\Domains\Core\Http\Controllers\DepartmentController;
use App\Domains\Core\Http\Controllers\EmployeeController;
use App\Domains\Core\Http\Controllers\JobLevelController;
use App\Domains\Core\Http\Controllers\JobMovementController;
use App\Domains\Core\Http\Controllers\PositionController;
use App\Domains\Core\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
// Bulk CSV export/import — declared before the resource so the literal segments
// win over the `employees/{employee}` wildcard.
Route::get('employees/export', [EmployeeController::class, 'export'])->name('employees.export');
Route::get('employees/import/template', [EmployeeController::class, 'importTemplate'])->name('employees.import.template');
Route::post('employees/import', [EmployeeController::class, 'import'])->name('employees.import');

Route::apiResource('employees', EmployeeController::class);

// Profile photo upload (HR-side; self-service equivalent lives under /ess).
Route::post('employees/{employee}/photo', [EmployeeController::class, 'uploadPhoto'])->name('employees.photo');

// Org master data (branches, job levels, departments, units, positions). Read: employee.view|master.manage; write: master.manage.
Route::prefix('org')->group(function () {
    Route::apiResource('branches', BranchController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::apiResource('job-levels', JobLevelController::class)->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['job-levels' => 'jobLevel']);
    Route::apiResource('departments', DepartmentController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::apiResource('units', UnitController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::apiResource('positions', PositionController::class)->only(['index', 'store', 'update', 'destroy']);
});

// Job movement — mutasi/promosi (FR-CORE-8).
Route::get('employees/{employee}/movements', [JobMovementController::class, 'index'])->name('employees.movements.index');
Route::post('employees/{employee}/movements', [JobMovementController::class, 'store'])->name('employees.movements.store');

// Onboarding / offboarding checklists (FR-CORE-7, FR-CORE-9).
Route::get('employees/{employee}/checklist', [ChecklistController::class, 'index'])->name('employees.checklist.index');
Route::post('employees/{employee}/checklist', [ChecklistController::class, 'start'])->name('employees.checklist.start');
Route::post('checklist-items/{checklistItem}/toggle', [ChecklistController::class, 'toggle'])->name('checklist-items.toggle');
