<?php

use App\Domains\Payroll\Http\Controllers\AdjustmentController;
use App\Domains\Payroll\Http\Controllers\EmployeeSalaryController;
use App\Domains\Payroll\Http\Controllers\LoanController;
use App\Domains\Payroll\Http\Controllers\MinimumWageController;
use App\Domains\Payroll\Http\Controllers\PayrollRunController;
use App\Domains\Payroll\Http\Controllers\PayslipController;
use App\Domains\Payroll\Http\Controllers\ReportController;
use App\Domains\Payroll\Http\Controllers\SalaryComponentController;
use App\Domains\Payroll\Http\Controllers\ThrController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('payroll')->name('payroll.')->group(function () {
    Route::get('minimum-wages', [MinimumWageController::class, 'index'])->name('minimum-wages.index');

    Route::apiResource('salary-components', SalaryComponentController::class);

    // An employee's recurring salary assignments (basic + allowances/deductions).
    Route::get('employees/{employee}/salary', [EmployeeSalaryController::class, 'index'])->name('employees.salary.index');
    Route::post('employees/{employee}/salary', [EmployeeSalaryController::class, 'store'])->name('employees.salary.store');
    Route::delete('employees/{employee}/salary/{assignment}', [EmployeeSalaryController::class, 'destroy'])->name('employees.salary.destroy');

    // Payroll runs + lifecycle.
    Route::get('runs', [PayrollRunController::class, 'index'])->name('runs.index');
    Route::post('runs', [PayrollRunController::class, 'store'])->name('runs.store');
    Route::get('runs/{run}', [PayrollRunController::class, 'show'])->name('runs.show');
    Route::post('runs/{run}/calculate', [PayrollRunController::class, 'calculate'])->name('runs.calculate');
    Route::get('runs/{run}/approvals', [PayrollRunController::class, 'approvals'])->name('runs.approvals.index');
    Route::post('runs/{run}/approvals/{approval}', [PayrollRunController::class, 'act'])->name('runs.approvals.act');
    Route::post('runs/{run}/lock', [PayrollRunController::class, 'lock'])->name('runs.lock');

    // Loans / kasbon (FR-PAY-9).
    Route::get('loans', [LoanController::class, 'index'])->name('loans.index');
    Route::post('loans', [LoanController::class, 'store'])->name('loans.store');
    Route::post('loans/{loan}/approve', [LoanController::class, 'approve'])->name('loans.approve');

    // THR (FR-PAY-7).
    Route::post('thr', [ThrController::class, 'store'])->name('thr.store');

    // Statutory reports (FR-RPT-3 SIPP, PPh 21). JSON or ?format=csv.
    Route::get('runs/{run}/reports/sipp', [ReportController::class, 'sipp'])->name('runs.reports.sipp');
    Route::get('runs/{run}/reports/pph21', [ReportController::class, 'pph21'])->name('runs.reports.pph21');

    // Payroll F2: disbursement file (FR-PAY-10), 1721-A1 bukti potong (FR-PAY-14), adjustments (FR-PAY-11).
    Route::get('runs/{run}/disbursement', [ReportController::class, 'disbursement'])->name('runs.disbursement');
    Route::get('employees/{employee}/bukti-potong', [ReportController::class, 'buktiPotong'])->name('employees.bukti-potong');
    Route::get('adjustments', [AdjustmentController::class, 'index'])->name('adjustments.index');
    Route::post('adjustments', [AdjustmentController::class, 'store'])->name('adjustments.store');
    Route::post('adjustments/{adjustment}/void', [AdjustmentController::class, 'void'])->name('adjustments.void');

    // Payslips.
    Route::get('runs/{run}/payslips', [PayslipController::class, 'index'])->name('runs.payslips.index');
    Route::get('payslips/{payslip}', [PayslipController::class, 'show'])->name('payslips.show');
    Route::get('payslips/{payslip}/pdf', [PayslipController::class, 'download'])->name('payslips.pdf');
});
