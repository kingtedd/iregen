<?php

namespace App\Services;

class ApiRequestService
{
    private ApiHttpService $httpService;

    public function __construct(?ApiHttpService $httpService = null)
    {
        $this->httpService = $httpService ?? new ApiHttpService();
    }

    /**
     * @param array<string, mixed> $definition
     * @param array<string, mixed> $parameterValues
     * @return array<string, mixed>
     */
    public function executeRequest(array $definition, array $parameterValues = []): array
    {
        try {
            $method = strtoupper((string) ($definition['method'] ?? 'GET'));
            $endpoint = $this->substituteVariables((string) ($definition['endpoint'] ?? ''), $parameterValues);

            $headers = is_array($definition['headers'] ?? null) ? $definition['headers'] : [];
            $headers = $this->substituteArray($headers, $parameterValues);

            $authConfig = is_array($definition['auth_config'] ?? null) ? $definition['auth_config'] : [];
            $authConfig = $this->substituteArray($authConfig, $parameterValues);

            $requestTemplate = $definition['request_template'] ?? null;
            $payload = is_array($requestTemplate)
                ? $this->substituteArray($requestTemplate, $parameterValues)
                : $parameterValues;

            if (! is_array($payload)) {
                $payload = [];
            }

            $runtimeDefinition = [
                'endpoint' => $endpoint,
                'method' => $method,
                'headers' => $headers,
                'auth_type' => (string) ($definition['auth_type'] ?? 'none'),
                'auth_config' => $authConfig,
            ];

            $result = $this->httpService->execute($runtimeDefinition, $payload);

            return [
                'ok' => (bool) ($result['ok'] ?? false),
                'success' => (bool) ($result['ok'] ?? false),
                'status' => $result['status'] ?? null,
                'body' => $result['body'] ?? null,
                'latency_ms' => $result['latency_ms'] ?? null,
                'error' => ($result['ok'] ?? false) ? null : ($result['message'] ?? 'Request failed'),
                'message' => $result['message'] ?? null,
                'request' => [
                    'method' => $method,
                    'endpoint' => $endpoint,
                    'headers' => $headers,
                    'query_params' => in_array($method, ['GET', 'DELETE'], true) ? $payload : null,
                    'body' => in_array($method, ['GET', 'DELETE'], true) ? null : $payload,
                ],
            ];
        } catch (\Throwable $exception) {
            return [
                'ok' => false,
                'success' => false,
                'status' => null,
                'body' => null,
                'latency_ms' => null,
                'error' => $exception->getMessage(),
                'message' => $exception->getMessage(),
                'request' => null,
            ];
        }
    }

    private function substituteVariables(string $value, array $parameterValues): string
    {
        $result = $value;

        foreach ($parameterValues as $name => $parameterValue) {
            $key = str_starts_with((string) $name, '$') ? (string) $name : '$' . (string) $name;
            $result = str_replace($key, (string) $parameterValue, $result);
        }

        return $result;
    }

    /**
     * @param array<int|string, mixed> $value
     * @param array<string, mixed> $parameterValues
     * @return array<int|string, mixed>
     */
    private function substituteArray(array $value, array $parameterValues): array
    {
        $result = [];

        foreach ($value as $key => $item) {
            $result[$key] = $this->substituteMixed($item, $parameterValues);
        }

        return $result;
    }

    private function substituteMixed(mixed $value, array $parameterValues): mixed
    {
        if (is_array($value)) {
            return $this->substituteArray($value, $parameterValues);
        }

        if (! is_string($value)) {
            return $value;
        }

        return $this->substituteVariables($value, $parameterValues);
    }
}
