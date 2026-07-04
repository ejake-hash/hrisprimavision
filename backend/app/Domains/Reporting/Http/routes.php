<?php

use App\Domains\Reporting\Http\Controllers\AnalyticsController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('reporting')->name('reporting.')->group(function () {
    Route::get('headcount', [AnalyticsController::class, 'headcount'])->name('headcount');
    Route::get('payroll-cost', [AnalyticsController::class, 'payrollCost'])->name('payroll-cost');
    Route::get('turnover', [AnalyticsController::class, 'turnover'])->name('turnover');
    Route::get('employees/export', [AnalyticsController::class, 'employees'])->name('employees.export');
});
