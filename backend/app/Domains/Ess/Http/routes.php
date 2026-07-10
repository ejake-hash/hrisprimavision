<?php

use App\Domains\Ess\Http\Controllers\ApprovalInboxController;
use App\Domains\Ess\Http\Controllers\DirectoryController;
use App\Domains\Ess\Http\Controllers\MyPayslipController;
use App\Domains\Ess\Http\Controllers\NotificationController;
use App\Domains\Ess\Http\Controllers\ProfileChangeController;
use App\Domains\Ess\Http\Controllers\ProfilePhotoController;
use Illuminate\Support\Facades\Route;

// Registered under /api/v1 with ['auth:sanctum','tenant'] by routes/api.php.
Route::prefix('ess')->name('ess.')->group(function () {
    // Notifications (FR-ESS-5) — every authenticated user has a feed.
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Manager Self-Service unified approvals inbox (FR-ESS-6).
    Route::get('approvals', [ApprovalInboxController::class, 'index'])->name('approvals.index');

    // Self-service payslip access (FR-ESS-2). Detail/PDF reuse payroll payslip endpoints.
    Route::get('payslips', [MyPayslipController::class, 'index'])->name('payslips.index');

    // Employee directory (FR-ESS-8) — available to every staff member.
    Route::get('directory', [DirectoryController::class, 'index'])->name('directory.index');

    // Self-service profile photo (FR-ESS-4) — applied directly, no approval.
    Route::get('profile-photo', [ProfilePhotoController::class, 'show'])->name('profile-photo.show');
    Route::post('profile-photo', [ProfilePhotoController::class, 'store'])->name('profile-photo.store');

    // Self-service profile change requests (FR-ESS-4).
    Route::get('profile-changes', [ProfileChangeController::class, 'index'])->name('profile-changes.index');
    Route::post('profile-changes', [ProfileChangeController::class, 'store'])->name('profile-changes.store');
    Route::post('profile-changes/{profileChangeRequest}/approve', [ProfileChangeController::class, 'approve'])->name('profile-changes.approve');
    Route::post('profile-changes/{profileChangeRequest}/reject', [ProfileChangeController::class, 'reject'])->name('profile-changes.reject');
});
