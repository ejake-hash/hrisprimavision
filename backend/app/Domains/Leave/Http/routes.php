<?php

use App\Domains\Leave\Http\Controllers\LeaveBalanceController;
use App\Domains\Leave\Http\Controllers\LeaveCalendarController;
use App\Domains\Leave\Http\Controllers\LeaveRequestController;
use App\Domains\Leave\Http\Controllers\LeaveTypeController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('leave')->name('leave.')->group(function () {
    Route::get('types', [LeaveTypeController::class, 'index'])->name('types.index');
    Route::post('types', [LeaveTypeController::class, 'store'])->name('types.store');
    Route::put('types/{leaveType}', [LeaveTypeController::class, 'update'])->name('types.update');
    Route::delete('types/{leaveType}', [LeaveTypeController::class, 'destroy'])->name('types.destroy');

    Route::get('balances', [LeaveBalanceController::class, 'index'])->name('balances.index');
    Route::get('calendar', [LeaveCalendarController::class, 'index'])->name('calendar.index');

    Route::get('requests', [LeaveRequestController::class, 'index'])->name('requests.index');
    Route::post('requests', [LeaveRequestController::class, 'store'])->name('requests.store');
    Route::post('requests/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])->name('requests.approve');
    Route::post('requests/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])->name('requests.reject');
    Route::post('requests/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel'])->name('requests.cancel');
});
