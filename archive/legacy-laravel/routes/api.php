<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Proxy (Laravel -> CI4)
|--------------------------------------------------------------------------
|
| Vue still calls /api/v1 from the Laravel host. Instead of keeping the old
| Laravel API implementation, forward every /api/v1 request to CI4.
| Configure CI4_API_BASE_URL in .env to match your environment.
|
*/
Route::prefix('v1')->any('{path?}', function (Request $request, ?string $path = null) {
    $baseUrl = rtrim((string) env('CI4_API_BASE_URL', 'http://127.0.0.1:8081/api/v1'), '/');
    $targetUrl = $baseUrl . ($path ? '/' . ltrim($path, '/') : '');

    $forwardHeaders = array_filter([
        'Authorization' => $request->header('Authorization'),
        'Accept' => $request->header('Accept'),
        'Content-Type' => $request->header('Content-Type'),
    ], static fn($value) => is_string($value) && $value !== '');

    try {
        $upstream = Http::withHeaders($forwardHeaders)
            ->timeout(90)
            ->send($request->method(), $targetUrl, [
                'query' => $request->query(),
                'body' => $request->getContent(),
            ]);
    } catch (\Throwable $exception) {
        return response()->json([
            'message' => 'Failed to reach CI4 API upstream.',
            'upstream' => $baseUrl,
            'error' => $exception->getMessage(),
        ], 503);
    }

    $response = response($upstream->body(), $upstream->status());

    foreach (['Content-Type', 'Content-Disposition', 'Cache-Control'] as $header) {
        $value = $upstream->header($header);
        if (is_string($value) && $value !== '') {
            $response->header($header, $value);
        }
    }

    return $response;
})->where('path', '.*');
