<?php

use App\Domains\Performance\Http\Controllers\CycleController;
use App\Domains\Performance\Http\Controllers\GoalController;
use App\Domains\Performance\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('performance')->name('performance.')->group(function () {
    Route::get('cycles', [CycleController::class, 'index'])->name('cycles.index');
    Route::post('cycles', [CycleController::class, 'store'])->name('cycles.store');
    Route::put('cycles/{cycle}', [CycleController::class, 'update'])->name('cycles.update');

    Route::get('goals', [GoalController::class, 'index'])->name('goals.index');
    Route::post('goals', [GoalController::class, 'store'])->name('goals.store');
    Route::put('goals/{goal}', [GoalController::class, 'update'])->name('goals.update');

    Route::get('reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::post('reviews', [ReviewController::class, 'upsert'])->name('reviews.upsert');
    Route::post('reviews/{review}/submit', [ReviewController::class, 'submit'])->name('reviews.submit');
});
