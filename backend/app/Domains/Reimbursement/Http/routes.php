<?php

use App\Domains\Reimbursement\Http\Controllers\ReimbursementCategoryController;
use App\Domains\Reimbursement\Http\Controllers\ReimbursementController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('reimbursement')->name('reimbursement.')->group(function () {
    Route::get('categories', [ReimbursementCategoryController::class, 'index'])->name('categories.index');
    Route::post('categories', [ReimbursementCategoryController::class, 'store'])->name('categories.store');
    Route::put('categories/{reimbursementCategory}', [ReimbursementCategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{reimbursementCategory}', [ReimbursementCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('requests', [ReimbursementController::class, 'index'])->name('requests.index');
    Route::post('requests', [ReimbursementController::class, 'store'])->name('requests.store');
    Route::post('requests/{reimbursementRequest}/approve', [ReimbursementController::class, 'approve'])->name('requests.approve');
    Route::post('requests/{reimbursementRequest}/reject', [ReimbursementController::class, 'reject'])->name('requests.reject');
    Route::post('requests/{reimbursementRequest}/pay', [ReimbursementController::class, 'pay'])->name('requests.pay');
});
