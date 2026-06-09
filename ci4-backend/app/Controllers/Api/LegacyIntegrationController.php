<?php

namespace App\Controllers\Api;

use App\Services\LegacyIntegrationService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Psr\Log\LoggerInterface;

class LegacyIntegrationController extends ApiBaseController
{
    private LegacyIntegrationService $integrationService;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $this->integrationService = new LegacyIntegrationService();
    }

    /**
     * GET /integrations/status
     * Return status of all configured legacy integrations from data_sources.
     */
    public function status()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $db = db_connect();

        // Get data sources that are legacy integration types
        $sources = $db->table('data_sources')
            ->where('tenant_id', $tenantId)
            ->where('deleted_at', null)
            ->whereIn('type', ['wazuh', 'fortigate', 'elasticsearch', 'zabbix'])
            ->get()
            ->getResultArray();

        $integrations = [];
        foreach ($sources as $source) {
            $config = json_decode($source['config'] ?? '{}', true) ?: [];
            $integrations[] = [
                'id'         => $source['id'],
                'name'       => $source['name'],
                'type'       => $source['type'],
                'is_active'  => (bool) ($source['is_active'] ?? false),
                'last_tested_at' => $source['last_tested_at'] ?? null,
                'has_config' => ! empty($config['base_url']),
            ];
        }

        return $this->response->setJSON([
            'data' => $integrations,
        ]);
    }

    /**
     * POST /integrations/(:segment)/test
     * Test connectivity to a specific integration type.
     * Body: { data_source_id: int } OR { base_url, username, password, api_key }
     */
    public function test(string $type)
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        if (! in_array($type, ['wazuh', 'fortigate', 'elasticsearch', 'zabbix'], true)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => ['type' => ['Invalid integration type. Must be: wazuh, fortigate, elasticsearch, or zabbix.']],
            ]);
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $input = $this->readInput();

        // Resolve config from data_source_id or direct input
        $config = [];
        if (! empty($input['data_source_id'])) {
            $source = db_connect()->table('data_sources')
                ->where('id', (int) $input['data_source_id'])
                ->where('tenant_id', $tenantId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if ($source === null) {
                return $this->response->setStatusCode(404)->setJSON([
                    'message' => 'Data source not found.',
                ]);
            }

            $config = json_decode($source['config'] ?? '{}', true) ?: [];

            // Update last_tested_at
            db_connect()->table('data_sources')
                ->where('id', (int) $input['data_source_id'])
                ->update(['last_tested_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);
        } else {
            $config = [
                'base_url' => $input['base_url'] ?? '',
                'username' => $input['username'] ?? '',
                'password' => $input['password'] ?? '',
                'api_key'  => $input['api_key'] ?? '',
            ];
        }

        $result = $this->integrationService->testConnection($type, $config);

        return $this->response->setJSON([
            'data' => $result,
        ]);
    }

    /**
     * POST /integrations/wazuh/fetch
     * Fetch data from Wazuh.
     * Body: { data_source_id: int, endpoint?: string, method?: string, body?: object }
     */
    public function wazuhFetch()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $input = $this->readInput();

        $config = $this->resolveConfig($input, $tenantId);
        if (isset($config['error'])) {
            return $this->response->setStatusCode($config['status'])->setJSON(['message' => $config['error']]);
        }

        $endpoint = $input['endpoint'] ?? '/overview';
        $method   = $input['method'] ?? 'GET';
        $body     = $input['body'] ?? null;

        $result = $this->integrationService->wazuhFetch($config, $endpoint, $method, $body);

        return $this->response->setJSON(['data' => $result]);
    }

    /**
     * POST /integrations/fortigate/fetch
     * Fetch data from Fortigate.
     */
    public function fortigateFetch()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $input = $this->readInput();

        $config = $this->resolveConfig($input, $tenantId);
        if (isset($config['error'])) {
            return $this->response->setStatusCode($config['status'])->setJSON(['message' => $config['error']]);
        }

        $endpoint = $input['endpoint'] ?? '/api/v2/monitor/system/status';
        $method   = $input['method'] ?? 'GET';
        $body     = $input['body'] ?? null;

        $result = $this->integrationService->fortigateFetch($config, $endpoint, $method, $body);

        return $this->response->setJSON(['data' => $result]);
    }

    /**
     * POST /integrations/elasticsearch/query
     * Query Elasticsearch.
     */
    public function elasticsearchQuery()
    {
        $context = $this->resolveAuthContext();
        if ($context instanceof ResponseInterface) {
            return $context;
        }

        $tenantId = (string) $context['user']['tenant_id'];
        $input = $this->readInput();

        $config = $this->resolveConfig($input, $tenantId);
        if (isset($config['error'])) {
            return $this->response->setStatusCode($config['status'])->setJSON(['message' => $config['error']]);
        }

        $index = $input['index'] ?? '*';
        $query = $input['query'] ?? null;

        $result = $this->integrationService->elasticsearchQuery($config, $index, $query);

        return $this->response->setJSON(['data' => $result]);
    }

    /**
     * Resolve config from data_source_id or direct input.
     */
    private function resolveConfig(array $input, string $tenantId): array
    {
        if (! empty($input['data_source_id'])) {
            $source = db_connect()->table('data_sources')
                ->where('id', (int) $input['data_source_id'])
                ->where('tenant_id', $tenantId)
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if ($source === null) {
                return ['error' => 'Data source not found.', 'status' => 404];
            }

            return json_decode($source['config'] ?? '{}', true) ?: [];
        }

        return [
            'base_url' => $input['base_url'] ?? '',
            'username' => $input['username'] ?? '',
            'password' => $input['password'] ?? '',
            'api_key'  => $input['api_key'] ?? '',
        ];
    }
}
