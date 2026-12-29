<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PasswordRecoveryController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\HouseController;
use App\Http\Controllers\Api\GisFootprintController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\RegistrationSyncController;
use Illuminate\Support\Facades\Route;

// Login is token-based. The browser never needs the Neon connection string.
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('auth/forgot-password', [PasswordRecoveryController::class, 'sendResetLink'])->middleware('throttle:5,1');
Route::post('auth/reset-password', [PasswordRecoveryController::class, 'resetPassword'])->middleware('throttle:5,1');

// Public read-only list: needed so all registration devices get the shared location dropdowns.
Route::get('locations/public', [LocationController::class, 'publicIndex'])->middleware('throttle:120,1');

Route::middleware(['auth:sanctum', 'throttle:120,1', \App\Http\Middleware\RegistrarAccessMiddleware::class])->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    // Server-hosted staff accounts, restricted to Admin and super-admin in the controller.
    Route::prefix('admin/users')->group(function () {
        Route::get('/', [AdminUserController::class, 'index']);
        Route::post('/', [AdminUserController::class, 'store']);
        Route::put('{user}', [AdminUserController::class, 'update']);
        Route::delete('{user}', [AdminUserController::class, 'destroy']);
    });

    // Shared location tree used by the registration form and admin manager.
    Route::prefix('locations')->group(function () {
        Route::get('/', [LocationController::class, 'index']);
        Route::post('import', [LocationController::class, 'import']);

        Route::post('regions', [LocationController::class, 'storeRegion']);
        Route::put('regions', [LocationController::class, 'updateRegion']);
        Route::delete('regions', [LocationController::class, 'deleteRegion']);

        Route::post('districts', [LocationController::class, 'storeDistrict']);
        Route::put('districts', [LocationController::class, 'updateDistrict']);
        Route::delete('districts', [LocationController::class, 'deleteDistrict']);

        Route::post('wards', [LocationController::class, 'storeWard']);
        Route::put('wards', [LocationController::class, 'updateWard']);
        Route::delete('wards', [LocationController::class, 'deleteWard']);

        Route::post('branches', [LocationController::class, 'storeBranch']);
        Route::put('branches', [LocationController::class, 'updateBranch']);
        Route::delete('branches', [LocationController::class, 'deleteBranch']);
    });

    // Browser-local registrations mirrored to Neon with idempotent client references.
    Route::get('registrations/sync', [RegistrationSyncController::class, 'index']);
    Route::post('registrations/sync', [RegistrationSyncController::class, 'upsert']);
    Route::delete('registrations/sync/{clientRef}', [RegistrationSyncController::class, 'destroy']);

    // NASRICT GIS: field GPS roof matching and explicit registrar confirmation.
    Route::prefix('gis/footprints')->group(function () {
        Route::get('match', [GisFootprintController::class, 'match'])->middleware('throttle:60,1');
        Route::get('house/{houseId}', [GisFootprintController::class, 'forHouse'])->where('houseId', '[A-Za-z0-9-]+')->middleware('throttle:60,1');
        Route::put('{footprint}/geometry', [GisFootprintController::class, 'saveEditedGeometry'])->whereNumber('footprint')->middleware('throttle:20,1');
        Route::post('{footprint}/confirm', [GisFootprintController::class, 'confirm'])->whereNumber('footprint')->middleware('throttle:30,1');
    });

    // Existing building registration API, retained.
    Route::prefix('houses')->group(function () {
        Route::get('stats', [HouseController::class, 'stats']);
        Route::get('check', [HouseController::class, 'check']);
        Route::get('/', [HouseController::class, 'index']);
        Route::post('/', [HouseController::class, 'store']);
        Route::post('{house}/photos', [HouseController::class, 'photo']);
        Route::post('{house}/verify', [HouseController::class, 'verify']);
    });
});
