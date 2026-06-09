<?php

namespace App\Services;

class ApiHttpService
{
    /**
     * @param array<string, mixed> $definition
     * @param array<string, mixed> $parameters
     * @return array<string, mixed>
     */
    public function execute(array $definition, array $parameters = []): array
    {
        $endpoint = (string) ($definition['endpoint'] ?? '');
        $method = strtoupper((string) ($definition['method'] ?? 'GET'));

        if ($endpoint === '') {
            return [
                'ok' => false,
                'status' => null,
                'body' => null,
                'latency_ms' => 0,
                'message' => 'Endpoint is required.',
            ];
        }

        $url = $this->buildUrl($endpoint, $parameters, $method);
        $headers = $this->normalizeHeaders($definition['headers'] ?? []);
        $headers = $this->applyAuthHeaders(
            $headers,
            (string) ($definition['auth_type'] ?? 'none'),
            is_array($definition['auth_config'] ?? null) ? $definition['auth_config'] : []
        );

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER => $this->stringifyHeaders($headers),
        ]);

        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $payload = json_encode($parameters);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload === false ? '{}' : $payload);
        }

        $start = microtime(true);
        $raw = curl_exec($ch);
        $latency = (int) round((microtime(true) - $start) * 1000);

        if ($raw === false) {
            $message = curl_error($ch);
            curl_close($ch);

            return [
                'ok' => false,
                'status' => null,
                'body' => null,
                'latency_ms' => $latency,
                'message' => 'Connection failed: ' . $message,
            ];
        }

        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $headerRaw = substr($raw, 0, $headerSize);
        $bodyRaw = substr($raw, $headerSize);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: '';
        curl_close($ch);

        $body = $this->parseBody($bodyRaw, $contentType);

        return [
            'ok' => $status >= 200 && $status < 300,
            'status' => $status,
            'body' => $body,
            'latency_ms' => $latency,
            'message' => $status >= 200 && $status < 300 ? null : 'HTTP ' . $status,
            'response_headers' => $this->parseResponseHeaders($headerRaw),
        ];
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function buildUrl(string $endpoint, array &$parameters, string $method): string
    {
        $url = preg_replace_callback('/\{(\w+)\}/', function (array $matches) use (&$parameters): string {
            $key = $matches[1];
            if (! array_key_exists($key, $parameters)) {
                return $matches[0];
            }

            $value = (string) $parameters[$key];
            unset($parameters[$key]);

            return rawurlencode($value);
        }, $endpoint);

        if (! is_string($url)) {
            $url = $endpoint;
        }

        if (in_array($method, ['GET', 'DELETE'], true) && $parameters !== []) {
            $separator = str_contains($url, '?') ? '&' : '?';
            $url .= $separator . http_build_query($parameters);
            $parameters = [];
        }

        return $url;
    }

    /**
     * @param array<string, mixed> $headers
     * @param array<string, mixed> $authConfig
     * @return array<string, string>
     */
    private function applyAuthHeaders(array $headers, string $authType, array $authConfig): array
    {
        $type = strtolower($authType);

        if (! isset($headers['Accept'])) {
            $headers['Accept'] = 'application/json';
        }

        if (! isset($headers['Content-Type'])) {
            $headers['Content-Type'] = 'application/json';
        }

        if ($type === 'bearer') {
            $token = (string) ($authConfig['token'] ?? '');
            if ($token !== '') {
                $headers['Authorization'] = 'Bearer ' . $token;
            }
        }

        if ($type === 'basic') {
            $username = (string) ($authConfig['username'] ?? '');
            $password = (string) ($authConfig['password'] ?? '');
            $headers['Authorization'] = 'Basic ' . base64_encode($username . ':' . $password);
        }

        if ($type === 'api_key') {
            $headerName = (string) ($authConfig['key_name'] ?? ($authConfig['key'] ?? 'X-API-Key'));
            $headerValue = (string) ($authConfig['key_value'] ?? ($authConfig['value'] ?? ''));

            if ($headerName !== '' && $headerValue !== '') {
                $headers[$headerName] = $headerValue;
            }
        }

        return $headers;
    }

    /**
     * @param array<string, mixed> $headers
     * @return array<string, string>
     */
    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];

        foreach ($headers as $name => $value) {
            if (is_string($name) && $name !== '') {
                $normalized[$name] = (string) $value;
            }
        }

        return $normalized;
    }

    /**
     * @param array<string, string> $headers
     * @return list<string>
     */
    private function stringifyHeaders(array $headers): array
    {
        $result = [];

        foreach ($headers as $name => $value) {
            $result[] = $name . ': ' . $value;
        }

        return $result;
    }

    private function parseBody(string $rawBody, string $contentType): mixed
    {
        $looksLikeJson = str_contains(strtolower($contentType), 'application/json');

        if (! $looksLikeJson) {
            $trimmed = trim($rawBody);
            $looksLikeJson = $trimmed !== '' && ($trimmed[0] === '{' || $trimmed[0] === '[');
        }

        if ($looksLikeJson) {
            $decoded = json_decode($rawBody, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return $rawBody;
    }

    /**
     * @return array<string, string>
     */
    private function parseResponseHeaders(string $headerRaw): array
    {
        $headers = [];
        $lines = preg_split('/\r\n|\r|\n/', trim($headerRaw));

        if (! is_array($lines)) {
            return $headers;
        }

        foreach ($lines as $line) {
            $pos = strpos($line, ':');
            if ($pos === false) {
                continue;
            }

            $name = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));

            if ($name !== '') {
                $headers[$name] = $value;
            }
        }

        return $headers;
    }
}
