<?php

namespace App\Services;

use App\Models\ApiDefinition;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Crypt;

class ApiRequestService
{
    /**
     * Execute API request with parameter substitution
     */
    public function executeRequest(
        ApiDefinition $definition,
        array $parameterValues = []
    ): array {
        try {
            // Build endpoint with path parameters if needed
            $endpoint = $this->buildEndpoint($definition->endpoint, $parameterValues);

            // Prepare headers
            $headers = $this->prepareHeaders($definition, $parameterValues);

            // Prepare request - disable SSL verification for self-signed certificates
            $request = Http::withHeaders($headers)
                ->withoutVerifying()  // Ignore HTTPS certificate verification
                ->timeout(30);

            $method = strtoupper($definition->method);
            $queryParams = null;
            $requestBody = null;

            // Build request body/params and execute
            switch ($method) {
                case 'GET':
                    $queryParams = $this->buildQueryParams($definition, $parameterValues);
                    $response = $request->get($endpoint, $queryParams);
                    break;
                case 'POST':
                    $requestBody = $this->buildRequestBody($definition, $parameterValues);
                    $response = $request->post($endpoint, $requestBody);
                    break;
                case 'PUT':
                    $requestBody = $this->buildRequestBody($definition, $parameterValues);
                    $response = $request->put($endpoint, $requestBody);
                    break;
                case 'PATCH':
                    $requestBody = $this->buildRequestBody($definition, $parameterValues);
                    $response = $request->patch($endpoint, $requestBody);
                    break;
                case 'DELETE':
                    $response = $request->delete($endpoint);
                    break;
                default:
                    throw new \Exception('Unsupported HTTP method: ' . $method);
            }

            return [
                'ok' => true,
                'success' => true,
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
                'latency_ms' => 0,
                'error' => null,
                'message' => null,
                // Request details for display in modal
                'request' => [
                    'method' => $method,
                    'endpoint' => $endpoint,
                    'headers' => $headers,
                    'query_params' => $queryParams,
                    'body' => $requestBody,
                ],
            ];
        } catch (\Exception $e) {
            return [
                'ok' => false,
                'success' => false,
                'status' => null,
                'body' => null,
                'latency_ms' => null,
                'error' => $e->getMessage(),
                'message' => $e->getMessage(),
                'request' => null,
            ];
        }
    }

    /**
     * Build endpoint with path parameter substitution
     */
    private function buildEndpoint(string $endpoint, array $parameterValues): string
    {
        $result = $endpoint;

        foreach ($parameterValues as $varName => $value) {
            $key = strpos($varName, '$') === 0 ? $varName : '$' . $varName;
            $result = str_replace($key, $value, $result);
        }

        return $result;
    }

    /**
     * Prepare headers with variable substitution
     */
    private function prepareHeaders(ApiDefinition $definition, array $parameterValues): array
    {
        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        // Add custom headers from definition if any
        if ($definition->headers) {
            foreach ($definition->headers as $name => $value) {
                $headers[$name] = $this->substituteVariable($value, $parameterValues);
            }
        }

        // Add authentication
        if ($definition->auth_type !== 'none' && $definition->auth_config) {
            match ($definition->auth_type) {
                'bearer' => $headers['Authorization'] = 'Bearer ' . ($definition->auth_config['token'] ?? ''),
                'api_key' => $headers[$definition->auth_config['key_name'] ?? 'X-API-Key'] = $definition->auth_config['key_value'] ?? '',
                'basic' => $headers['Authorization'] = 'Basic ' . base64_encode(
                    ($definition->auth_config['username'] ?? '') . ':' . ($definition->auth_config['password'] ?? '')
                ),
                default => null,
            };
        }

        return $headers;
    }

    /**
     * Build query parameters from template
     */
    private function buildQueryParams(ApiDefinition $definition, array $parameterValues): array
    {
        if (!$definition->request_template) {
            return $parameterValues;
        }

        // If template is structured, use request_template -> build
        // Otherwise, use simple parameter values
        $built = $definition->buildRequest($parameterValues);
        
        return is_array($built) ? $built : $parameterValues;
    }

    /**
     * Build request body from template
     */
    private function buildRequestBody(ApiDefinition $definition, array $parameterValues): array
    {
        if (!$definition->request_template) {
            return $parameterValues;
        }

        return $definition->buildRequest($parameterValues);
    }

    /**
     * Substitute single variable in string
     */
    private function substituteVariable(mixed $value, array $parameterValues): mixed
    {
        if (!is_string($value)) {
            return $value;
        }

        $result = $value;
        foreach ($parameterValues as $varName => $varValue) {
            $key = strpos($varName, '$') === 0 ? $varName : '$' . $varName;
            $result = str_replace($key, $varValue, $result);
        }

        return $result;
    }
}
