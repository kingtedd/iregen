<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::any('/v1/api/{path?}', function () {
    return response()->json([
        'message' => 'Legacy Laravel API path has been retired. Use CI4 API at /api/v1 on the CI4 host.',
    ], 410);
})->where('path', '.*');

Route::get('/{any?}', function (Request $request, ?string $any = null) {
    $base = rtrim((string) env('CI4_APP_BASE_URL', 'http://127.0.0.1:8081'), '/');
    $path = $any ? '/' . ltrim($any, '/') : '/';
    $query = $request->getQueryString();

    return redirect()->away($base . $path . ($query ? ('?' . $query) : ''));
})->where('any', '^(?!api(/|$)).*$');

