<?php
// routes/api.php ku dar: require __DIR__.'/dhismo.php';   (Sanctum: App iyo Web labadaba isla API)
use App\Http\Controllers\Api\HouseController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'throttle:120,1'])->prefix('houses')->group(function () {
    Route::get('stats', [HouseController::class, 'stats']);
    Route::get('check', [HouseController::class, 'check']);
    Route::get('/', [HouseController::class, 'index']);
    Route::post('/', [HouseController::class, 'store']);
    Route::post('{house}/photos', [HouseController::class, 'photo']);
    Route::post('{house}/verify', [HouseController::class, 'verify']);
});
