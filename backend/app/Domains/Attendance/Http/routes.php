<?php

use App\Domains\Attendance\Http\Controllers\AttendanceController;
use App\Domains\Attendance\Http\Controllers\OvertimeController;
use App\Domains\Attendance\Http\Controllers\RosterController;
use App\Domains\Attendance\Http\Controllers\ShiftController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('attendance')->name('attendance.')->group(function () {
    Route::post('clock-in', [AttendanceController::class, 'clockIn'])->name('clock-in');
    Route::post('clock-out', [AttendanceController::class, 'clockOut'])->name('clock-out');
    Route::get('records', [AttendanceController::class, 'index'])->name('records.index');

    // Shift & schedule management / roster (FR-ATT-8).
    Route::get('shifts', [ShiftController::class, 'index'])->name('shifts.index');
    Route::post('shifts', [ShiftController::class, 'store'])->name('shifts.store');
    Route::put('shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');
    Route::delete('shifts/{shift}', [ShiftController::class, 'destroy'])->name('shifts.destroy');
    Route::get('roster', [RosterController::class, 'index'])->name('roster.index');
    Route::post('roster/assign', [RosterController::class, 'assign'])->name('roster.assign');
});

Route::prefix('overtime')->name('overtime.')->group(function () {
    Route::get('/', [OvertimeController::class, 'index'])->name('index');
    Route::post('/', [OvertimeController::class, 'store'])->name('store');
    Route::post('{overtimeRequest}/act', [OvertimeController::class, 'act'])->name('act');
});
