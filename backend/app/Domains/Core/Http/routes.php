<?php

use App\Domains\Core\Http\Controllers\ChecklistController;
use App\Domains\Core\Http\Controllers\EmployeeController;
use App\Domains\Core\Http\Controllers\JobMovementController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::apiResource('employees', EmployeeController::class);

// Job movement — mutasi/promosi (FR-CORE-8).
Route::get('employees/{employee}/movements', [JobMovementController::class, 'index'])->name('employees.movements.index');
Route::post('employees/{employee}/movements', [JobMovementController::class, 'store'])->name('employees.movements.store');

// Onboarding / offboarding checklists (FR-CORE-7, FR-CORE-9).
Route::get('employees/{employee}/checklist', [ChecklistController::class, 'index'])->name('employees.checklist.index');
Route::post('employees/{employee}/checklist', [ChecklistController::class, 'start'])->name('employees.checklist.start');
Route::post('checklist-items/{checklistItem}/toggle', [ChecklistController::class, 'toggle'])->name('checklist-items.toggle');
