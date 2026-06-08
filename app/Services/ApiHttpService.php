<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class ApiHttpService
{
    /**
     * Execute an API call based on an ApiDefinition's config.
     * Returns ['ok' => bool, 'status' => int|null, 'body' => mixed, 'latency_ms' => int, 'message' => string|null]
     */
    public function execute(array $definition, array $parameters = []): array
    {
        $url      = $this->buildUrl($definition['endpoint'], $parameters);
        $method   = strtolower($definition['method'] ?? 'get');
        $headers  = $definition['headers'] ?? [];
        $authType = $definition['auth_type'] ?? 'none';
        $authCfg  = $definition['auth_config'] ?? [];

        // Build request with SSL verification disabled
        $request = Http::withHeaders($headers)
            ->withoutVerifying()  // Ignore HTTPS certificate verification for self-signed certs
            ->timeout(15);

        $request = $this->applyAuth($request, $authType, $authCfg);

        $start = microtime(true);

        try {
            $response = match ($method) {
                'get'    => $request->get($url, $parameters),
                'post'   => $request->post($url, $parameters),
                'put'    => $request->put($url, $parameters),
                'patch'  => $request->patch($url, $parameters),
                'delete' => $request->delete($url),
                default  => $request->get($url),
            };

            $latency = (int) round((microtime(true) - $start) * 1000);

            $body = $this->parseBody($response);

            return [
                'ok'         => $response->successful(),
                'status'     => $response->status(),
                'body'       => $body,
                'latency_ms' => $latency,
                'message'    => $response->successful() ? null : "HTTP {$response->status()}",
            ];
        } catch (ConnectionException $e) {
            return [
                'ok'         => false,
                'status'     => null,
                'body'       => null,
                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
                'message'    => 'Connection failed: ' . $e->getMessage(),
            ];
        }
    }

    private function buildUrl(string $endpoint, array &$parameters): string
    {
        // Replace {param} placeholders in URL template
        $url = preg_replace_callback('/\{(\w+)\}/', function ($matches) use (&$parameters) {
            $key = $matches[1];
            $val = $parameters[$key] ?? $matches[0];
            unset($parameters[$key]);
            return $val;
        }, $endpoint);

        return $url;
    }

    private function applyAuth($request, string $authType, array $authCfg)
    {
        return match ($authType) {
            'bearer'  => $request->withToken($authCfg['token'] ?? ''),
            'basic'   => $request->withBasicAuth($authCfg['username'] ?? '', $authCfg['password'] ?? ''),
            'api_key' => $this->applyApiKey($request, $authCfg),
            default   => $request,
        };
    }

    private function applyApiKey($request, array $authCfg)
    {
        $in    = $authCfg['in']    ?? 'header'; // 'header' or 'query'
        $key   = $authCfg['key']   ?? 'X-API-Key';
        $value = $authCfg['value'] ?? '';

        if ($in === 'query') {
            // Will be merged as query param — caller must handle
            return $request->withQueryParameters([$key => $value]);
        }

        return $request->withHeaders([$key => $value]);
    }

    private function parseBody($response): mixed
    {
        $contentType = $response->header('Content-Type') ?? '';

        if (str_contains($contentType, 'application/json')) {
            return $response->json();
        }

        return $response->body();
    }
}
