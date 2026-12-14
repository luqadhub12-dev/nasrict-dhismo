<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $interface = public_path('nasrict-interface.html');

    if (is_file($interface)) {
        return response()->file($interface);
    }

    return response('Nasrict interface file is missing.', 404);
});

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => 'Nasrict-Dhismo',
    ]);
});
