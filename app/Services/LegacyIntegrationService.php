<?php

namespace App\Services;

class LegacyIntegrationService
{
    /**
     * Make an HTTP request to a legacy integration endpoint.
     */
    protected function httpRequest(string $url, string $method = 'GET', array $headers = [], ?array $body = null, int $timeout = 30): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headers,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return [
                'success'   => false,
                'http_code' => 0,
                'error'     => $error ?: 'Connection failed',
                'data'      => null,
            ];
        }

        $decoded = json_decode((string) $response, true);

        return [
            'success'   => $httpCode >= 200 && $httpCode < 300,
            'http_code' => $httpCode,
            'error'     => $httpCode >= 400 ? "HTTP {$httpCode}" : null,
            'data'      => $decoded ?? $response,
        ];
    }

    /**
     * Test connectivity to an integration endpoint.
     */
    public function testConnection(string $type, array $config): array
    {
        $baseUrl  = rtrim($config['base_url'] ?? '', '/');
        $username = $config['username'] ?? '';
        $password = $config['password'] ?? '';
        $apiKey   = $config['api_key'] ?? '';

        if ($baseUrl === '') {
            return ['success' => false, 'message' => 'base_url is required'];
        }

        $headers = ['Accept: application/json'];

        if ($apiKey !== '') {
            $headers[] = "Authorization: Bearer {$apiKey}";
        } elseif ($username !== '' && $password !== '') {
            $headers[] = 'Authorization: Basic ' . base64_encode("{$username}:{$password}");
        }

        // Test endpoint depends on type
        $testUrl = match ($type) {
            'wazuh'         => $baseUrl . '/overview',
            'fortigate'     => $baseUrl . '/api/v2/monitor/system/status',
            'elasticsearch' => $baseUrl . '/_cluster/health',
            default         => $baseUrl . '/',
        };

        $result = $this->httpRequest($testUrl, 'GET', $headers);

        return [
            'success'   => $result['success'],
            'message'   => $result['success'] ? 'Connection successful' : ($result['error'] ?? 'Connection failed'),
            'http_code' => $result['http_code'],
        ];
    }

    /**
     * Fetch data from Wazuh API.
     */
    public function wazuhFetch(array $config, string $endpoint = '/overview', string $method = 'GET', ?array $body = null): array
    {
        $baseUrl = rtrim($config['base_url'] ?? '', '/');
        $headers = ['Accept: application/json', 'Content-Type: application/json'];

        // Authenticate with Wazuh
        $username = $config['username'] ?? '';
        $password = $config['password'] ?? '';

        if ($username !== '' && $password !== '') {
            $authResult = $this->httpRequest(
                $baseUrl . '/security/user/authenticate',
                'POST',
                ['Content-Type: application/json'],
                null,
                15
            );

            // Wazuh uses Basic auth for initial token
            $headers[] = 'Authorization: Basic ' . base64_encode("{$username}:{$password}");
        }

        if (! empty($config['api_key'])) {
            $headers[] = "Authorization: Bearer {$config['api_key']}";
        }

        return $this->httpRequest($baseUrl . $endpoint, $method, $headers, $body);
    }

    /**
     * Fetch data from Fortigate API.
     */
    public function fortigateFetch(array $config, string $endpoint = '/api/v2/monitor/system/status', string $method = 'GET', ?array $body = null): array
    {
        $baseUrl = rtrim($config['base_url'] ?? '', '/');
        $headers = ['Accept: application/json', 'Content-Type: application/json'];

        if (! empty($config['api_key'])) {
            $headers[] = "Authorization: Bearer {$config['api_key']}";
        }

        return $this->httpRequest($baseUrl . $endpoint, $method, $headers, $body);
    }

    /**
     * Query Elasticsearch.
     */
    public function elasticsearchQuery(array $config, string $index = '*', ?array $query = null): array
    {
        $baseUrl = rtrim($config['base_url'] ?? '', '/');
        $headers = ['Accept: application/json', 'Content-Type: application/json'];

        if (! empty($config['api_key'])) {
            $headers[] = "Authorization: ApiKey {$config['api_key']}";
        } elseif (! empty($config['username']) && ! empty($config['password'])) {
            $headers[] = 'Authorization: Basic ' . base64_encode("{$config['username']}:{$config['password']}");
        }

        $url = $baseUrl . '/' . ltrim($index, '/') . '/_search';

        $body = $query ?? [
            'query' => ['match_all' => new \stdClass()],
            'size'  => 10,
        ];

        return $this->httpRequest($url, 'POST', $headers, $body);
    }
}
