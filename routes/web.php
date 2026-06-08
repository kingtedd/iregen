<?php

use Illuminate\Support\Facades\Route;

Route::any('/{any?}', function () {
    return response()->json([
        'message' => 'Laravel host is retired for runtime traffic. Use CI4 host at http://127.0.0.1:8081.',
    ], 410);
})->where('any', '.*');

