<?php
// routes/backpack/custom.php ku dar:
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => config('backpack.base.route_prefix', ''), 'middleware' => ['web', backpack_middleware()]], function () {
    Route::crud('dhismo', \App\Http\Controllers\Admin\HouseCrudController::class);
    Route::get('dhismo-dashboard', fn () => view('dhismo::admin.dashboard'));
});
