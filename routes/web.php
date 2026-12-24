
<?php


use Illuminate\Http\Request;use Illuminate\Support\Facades\Route;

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


// Email password-reset form. The API validates the one-time token before changing credentials.
Route::get('/password/reset/{token}', function (Request $request, string $token) {
    return response()->view('auth.password-reset', [
        'token' => $token,
        'email' => (string) $request->query('email', ''),
    ], 200, ['Cache-Control' => 'no-store, no-cache, must-revalidate']);
})->middleware('throttle:20,1')->name('nasrict.password.reset');

// Application health check
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'app' => 'Nasrict-Dhismo',
    ]);
});
