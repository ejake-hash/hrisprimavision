<?php

use App\Domains\Attendance\Http\Controllers\AttendanceController;
use App\Domains\Attendance\Http\Controllers\OvertimeController;
use App\Domains\Attendance\Http\Controllers\RosterController;
use App\Domains\Attendance\Http\Controllers\RosterPeriodController;
use App\Domains\Attendance\Http\Controllers\ShiftController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('attendance')->name('attendance.')->group(function () {
    Route::post('clock-in', [AttendanceController::class, 'clockIn'])->name('clock-in');
    Route::post('clock-out', [AttendanceController::class, 'clockOut'])->name('clock-out');
    Route::post('mark', [AttendanceController::class, 'mark'])->name('mark'); // HR correction (ALPA/IZIN/SAKIT/…)
    Route::get('records', [AttendanceController::class, 'index'])->name('records.index');

    // Shift & schedule management / roster (FR-ATT-8).
    Route::get('shifts', [ShiftController::class, 'index'])->name('shifts.index');
    Route::post('shifts', [ShiftController::class, 'store'])->name('shifts.store');
    Route::put('shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');
    Route::delete('shifts/{shift}', [ShiftController::class, 'destroy'])->name('shifts.destroy');
    Route::get('roster', [RosterController::class, 'index'])->name('roster.index');
    Route::post('roster/assign', [RosterController::class, 'assign'])->name('roster.assign');

    // Monthly roster proposals with berjenjang approval (unit head → director).
    Route::get('roster-periods', [RosterPeriodController::class, 'index'])->name('roster-periods.index');
    Route::post('roster-periods', [RosterPeriodController::class, 'store'])->name('roster-periods.store');
    Route::get('roster-periods/{rosterPeriod}', [RosterPeriodController::class, 'show'])->name('roster-periods.show');
    Route::post('roster-periods/{rosterPeriod}/assign', [RosterPeriodController::class, 'assign'])->name('roster-periods.assign');
    Route::delete('roster-periods/{rosterPeriod}/assignments/{assignment}', [RosterPeriodController::class, 'removeAssignment'])->name('roster-periods.assignments.destroy');
    Route::post('roster-periods/{rosterPeriod}/submit', [RosterPeriodController::class, 'submit'])->name('roster-periods.submit');
    Route::post('roster-periods/{rosterPeriod}/act', [RosterPeriodController::class, 'act'])->name('roster-periods.act');
});

Route::prefix('overtime')->name('overtime.')->group(function () {
    Route::get('/', [OvertimeController::class, 'index'])->name('index');
    Route::post('/', [OvertimeController::class, 'store'])->name('store');
    Route::post('{overtimeRequest}/act', [OvertimeController::class, 'act'])->name('act');
});
