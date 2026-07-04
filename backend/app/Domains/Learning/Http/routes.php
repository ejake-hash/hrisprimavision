<?php

use App\Domains\Learning\Http\Controllers\CourseController;
use App\Domains\Learning\Http\Controllers\EnrollmentController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('learning')->name('learning.')->group(function () {
    Route::get('courses', [CourseController::class, 'index'])->name('courses.index');
    Route::post('courses', [CourseController::class, 'store'])->name('courses.store');
    Route::post('courses/{course}/lessons', [CourseController::class, 'addLesson'])->name('courses.lessons.store');

    Route::get('enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
    Route::post('enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
    Route::put('enrollments/{enrollment}/progress', [EnrollmentController::class, 'progress'])->name('enrollments.progress');
});
