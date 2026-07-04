<?php

use App\Domains\Engagement\Http\Controllers\AnnouncementController;
use App\Domains\Engagement\Http\Controllers\SignatureController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('engagement')->name('engagement.')->group(function () {
    Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::post('announcements/{announcement}/publish', [AnnouncementController::class, 'publish'])->name('announcements.publish');

    Route::get('signatures', [SignatureController::class, 'index'])->name('signatures.index');
    Route::post('signatures', [SignatureController::class, 'store'])->name('signatures.store');
    Route::post('signatures/{documentSignature}/sign', [SignatureController::class, 'sign'])->name('signatures.sign');
    Route::post('signatures/{documentSignature}/decline', [SignatureController::class, 'decline'])->name('signatures.decline');
});
