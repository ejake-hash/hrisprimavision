<?php

use App\Domains\Identity\Http\Controllers\Auth\LoginController;
use App\Domains\Identity\Http\Controllers\Auth\LogoutController;
use App\Domains\Identity\Http\Controllers\Auth\MeController;
use App\Domains\Identity\Http\Controllers\Auth\RefreshController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — versioned under /api/v1 (apiPrefix in bootstrap/app.php)
|--------------------------------------------------------------------------
| Domain routes are registered here (or split into per-domain route files
| under each app/Domains directory) as modules are built out.
*/

// Public: service health & version probe
Route::get('/health', fn () => response()->json([
    'service' => config('app.name'),
    'status' => 'ok',
    'version' => 'v1',
    'time' => now()->toIso8601String(),
]))->name('health');

// Authentication (Sanctum Bearer tokens)
Route::prefix('auth')->group(function () {
    Route::post('login', LoginController::class)
        ->middleware('throttle:login')
        ->name('auth.login');

    Route::middleware(['auth:sanctum', 'tenant', 'throttle:api'])->group(function () {
        Route::get('me', MeController::class)->name('auth.me');
        Route::post('logout', LogoutController::class)->name('auth.logout');
        Route::post('refresh', RefreshController::class)->name('auth.refresh');
    });
});

// Authenticated domain routes (per-domain files under app/Domains/*/Http/routes.php).
Route::middleware(['auth:sanctum', 'tenant', 'throttle:api'])->group(function () {
    require __DIR__.'/../app/Domains/Identity/Http/routes.php';
    require __DIR__.'/../app/Domains/Tenancy/Http/routes.php';
    require __DIR__.'/../app/Domains/Core/Http/routes.php';
    require __DIR__.'/../app/Domains/Payroll/Http/routes.php';
    require __DIR__.'/../app/Domains/Leave/Http/routes.php';
    require __DIR__.'/../app/Domains/Attendance/Http/routes.php';
    require __DIR__.'/../app/Domains/Reimbursement/Http/routes.php';
    require __DIR__.'/../app/Domains/Reporting/Http/routes.php';
    require __DIR__.'/../app/Domains/Ess/Http/routes.php';
    require __DIR__.'/../app/Domains/Recruitment/Http/routes.php';
    require __DIR__.'/../app/Domains/Performance/Http/routes.php';
    require __DIR__.'/../app/Domains/Engagement/Http/routes.php';
    require __DIR__.'/../app/Domains/Learning/Http/routes.php';
    require __DIR__.'/../app/Domains/Warehouse/Http/routes.php';
});
