
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Response;

Route::get('/', function () {
    $file = public_path('nasrict-interface.html');
    abort_unless(is_file($file), 404, 'Nasrict interface file is missing.');
    return Response::file($file, [
        'Content-Type' => 'text/html; charset=UTF-8',
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
    ]);
});

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'app' => 'Nasrict-Dhismo',
]));
