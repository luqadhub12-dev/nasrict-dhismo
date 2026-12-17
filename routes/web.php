
<?php

use Illuminate\Support\Facades\Route;

// Nasrict main interface
Route::get('/', function () {
    $file = public_path('nasrict-interface.html');

    abort_unless(
        is_file($file),
        404,
        'Nasrict interface file is missing.'
    );

    return response()->file($file, [
        'Content-Type' => 'text/html; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
    ]);
});

// Application health check
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => 'Nasrict-Dhismo',
    ]);
});
