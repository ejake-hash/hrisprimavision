<?php

use App\Domains\Recruitment\Http\Controllers\ApplicationController;
use App\Domains\Recruitment\Http\Controllers\CandidateController;
use App\Domains\Recruitment\Http\Controllers\VacancyController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('recruitment')->name('recruitment.')->group(function () {
    Route::get('vacancies', [VacancyController::class, 'index'])->name('vacancies.index');
    Route::post('vacancies', [VacancyController::class, 'store'])->name('vacancies.store');
    Route::put('vacancies/{vacancy}', [VacancyController::class, 'update'])->name('vacancies.update');
    Route::delete('vacancies/{vacancy}', [VacancyController::class, 'destroy'])->name('vacancies.destroy');

    Route::get('candidates', [CandidateController::class, 'index'])->name('candidates.index');
    Route::post('candidates', [CandidateController::class, 'store'])->name('candidates.store');

    Route::get('vacancies/{vacancy}/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::post('vacancies/{vacancy}/applications', [ApplicationController::class, 'store'])->name('applications.store');
    Route::post('applications/{application}/move', [ApplicationController::class, 'move'])->name('applications.move');
    Route::post('applications/{application}/hire', [ApplicationController::class, 'hire'])->name('applications.hire');
    Route::post('applications/{application}/interviews', [ApplicationController::class, 'scheduleInterview'])->name('applications.interviews.store');
});
