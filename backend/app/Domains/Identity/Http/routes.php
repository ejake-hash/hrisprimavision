<?php

use App\Domains\Identity\Http\Controllers\Auth\ChangePasswordController;
use App\Domains\Identity\Http\Controllers\RoleController;
use App\Domains\Identity\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Login-account management (create accounts for employees, assign roles, reset passwords).
// Gated by user.manage; role assignment additionally requires role.manage.
Route::apiResource('users', UserController::class);
Route::put('users/{user}/roles', [UserController::class, 'syncRoles'])->name('users.roles');
Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
// Role & Access management (role.manage). Listing also open to user.manage (for assignment UI).
Route::get('permissions', [RoleController::class, 'permissions'])->name('permissions.index');
Route::apiResource('roles', RoleController::class)->only(['index', 'store', 'update', 'destroy']);

// Self-service password change (any authenticated user).
Route::post('auth/change-password', ChangePasswordController::class)->name('auth.change-password');
