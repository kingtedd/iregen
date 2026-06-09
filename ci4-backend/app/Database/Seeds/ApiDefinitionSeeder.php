<?php

namespace App\Database\Seeds;

use App\Libraries\Uuid;
use CodeIgniter\Database\Seeder;

class ApiDefinitionSeeder extends Seeder
{
    public function run(): void
    {
        $db = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $tenant = $db->table('tenants')->where('slug', 'default')->get()->getRowArray();
        if (!$tenant) {
            echo "  [error] Tenant 'default' not found. Run TenantSeeder first.\n";
            return;
        }

        $zabbixSource = $db->table('data_sources')->where('tenant_id', $tenant['id'])->where('name', 'Zabbix Production')->get()->getRowArray();
        $elasticsearchSource = $db->table('data_sources')->where('tenant_id', $tenant['id'])->where('name', 'Elasticsearch/Wazuh')->get()->getRowArray();
        $fortigateSource = $db->table('data_sources')->where('tenant_id', $tenant['id'])->where('name', 'FortiGate Firewall')->get()->getRowArray();

        if (!$zabbixSource) echo "  [warn] Zabbix data source not found. Skipping Zabbix API definitions.\n";
        if (!$elasticsearchSource) echo "  [warn] Elasticsearch data source not found. Skipping Elasticsearch API definitions.\n";
        if (!$fortigateSource) echo "  [warn] FortiGate data source not found. Skipping FortiGate API definitions.\n";

        $builder = $db->table('api_definitions');
        $definitions = $this->getDefinitions($tenant['id'], $zabbixSource, $elasticsearchSource, $fortigateSource);

        foreach ($definitions as $def) {
            $existing = $builder->where('tenant_id', $tenant['id'])->where('name', $def['name'])->get()->getRowArray();
            if ($existing) {
                echo "  [skip] API '{$def['name']}' already exists.\n";
                continue;
            }
            $def['id'] = Uuid::v4();
            $def['created_at'] = $now;
            $def['updated_at'] = $now;
            $builder->insert($def);
            echo "  [ok] API '{$def['name']}' seeded.\n";
        }
    }

    private function getDefinitions(string $tenantId, ?array $zabbix, ?array $elastic, ?array $forti): array
    {
        $defs = [];

        if ($elastic) {
            $defs[] = [
                'tenant_id' => $tenantId, 'data_source_id' => $elastic['id'],
                'name' => 'Wazuh Authentication Success Events',
                'endpoint' => 'https://elasticsearch.example.com:9200/_search',
                'method' => 'POST', 'parameters' => '[]',
                'headers' => json_encode(['Content-Type' => 'application/json']),
                'auth_type' => 'basic', 'auth_config' => null,
                'request_template' => json_encode([
                    'version' => true, 'size' => 100,
                    'query' => ['bool' => ['must' => [], 'filter' => [
                        ['match_all' => []],
                        ['match_phrase' => ['rule.groups' => 'authentication_success']],
                        ['range' => ['timestamp' => ['gte' => '$dateStart', 'lte' => '$dateEnd', 'format' => 'strict_date_optional_time']]]
                    ]]],
                    'aggs' => ['2' => ['date_histogram' => ['field' => 'timestamp', 'fixed_interval' => '$interval', 'time_zone' => 'Asia/Jakarta', 'min_doc_count' => 1]]]
                ]),
                'variables' => json_encode([
                    ['name' => '$dateStart', 'type' => 'date', 'required' => true, 'default' => '2024-01-01T00:00:00.000Z', 'placeholder' => 'Start date', 'options' => []],
                    ['name' => '$dateEnd', 'type' => 'date', 'required' => true, 'default' => '2024-01-31T23:59:59.999Z', 'placeholder' => 'End date', 'options' => []],
                    ['name' => '$interval', 'type' => 'select', 'required' => false, 'default' => '1d', 'placeholder' => 'Histogram interval', 'options' => ['1h','6h','1d','7d','30d']]
                ]),
                'description' => 'Query authentication success events from Wazuh within date range',
                'is_active' => 1, 'created_by' => null,
            ];

            $defs[] = [
                'tenant_id' => $tenantId, 'data_source_id' => $elastic['id'],
                'name' => 'Wazuh Security Alerts by Hostname',
                'endpoint' => 'https://elasticsearch.example.com:9200/_search',
                'method' => 'POST', 'parameters' => '[]',
                'headers' => json_encode(['Content-Type' => 'application/json']),
                'auth_type' => 'basic', 'auth_config' => null,
                'request_template' => json_encode([
                    'version' => true, 'size' => 500,
                    'query' => ['bool' => ['must' => [], 'filter' => [
                        ['match_all' => []],
                        ['match_phrase' => ['predecoder.hostname' => '$hostname']],
                        ['exists' => ['field' => 'data.srcip']],
                        ['range' => ['timestamp' => ['gte' => '$dateStart', 'lte' => '$dateEnd', 'format' => 'strict_date_optional_time']]]
                    ], 'must_not' => [
                        ['match_phrase' => ['data.srcip' => '0.0.0.0']],
                        ['match_phrase' => ['data.dstip' => '0.0.0.0']]
                    ]]],
                    'aggs' => ['srcip_dist' => ['terms' => ['field' => 'data.srcip', 'size' => 100]]],
                    '_source' => ['excludes' => ['@timestamp']]
                ]),
                'variables' => json_encode([
                    ['name' => '$dateStart', 'type' => 'date', 'required' => true, 'default' => '2024-01-01T00:00:00.000Z', 'placeholder' => 'Start date', 'options' => []],
                    ['name' => '$dateEnd', 'type' => 'date', 'required' => true, 'default' => '2024-01-31T23:59:59.999Z', 'placeholder' => 'End date', 'options' => []],
                    ['name' => '$hostname', 'type' => 'string', 'required' => true, 'default' => 'server01', 'placeholder' => 'Hostname', 'options' => []]
                ]),
                'description' => 'Query security alerts filtered by hostname and date range',
                'is_active' => 1, 'created_by' => null,
            ];

            $defs[] = [
                'tenant_id' => $tenantId, 'data_source_id' => $elastic['id'],
                'name' => 'Network Traffic Analysis',
                'endpoint' => 'https://elasticsearch.example.com:9200/_search',
                'method' => 'POST', 'parameters' => '[]',
                'headers' => json_encode(['Content-Type' => 'application/json']),
                'auth_type' => 'basic', 'auth_config' => null,
                'request_template' => json_encode([
                    'size' => 1000,
                    'query' => ['bool' => ['filter' => [
                        ['match_phrase' => ['location' => '$location']],
                        ['range' => ['timestamp' => ['gte' => '$dateStart', 'lte' => '$dateEnd']]]
                    ]]],
                    'aggs' => ['traffic_by_protocol' => ['terms' => ['field' => 'network.protocol', 'size' => 50],
                        'aggs' => ['bytes_sent' => ['sum' => ['field' => 'network.bytes_out']], 'bytes_received' => ['sum' => ['field' => 'network.bytes_in']]]
                    ]]
                ]),
                'variables' => json_encode([
                    ['name' => '$dateStart', 'type' => 'date', 'required' => true, 'default' => '2024-01-01T00:00:00.000Z', 'placeholder' => 'Start date', 'options' => []],
                    ['name' => '$dateEnd', 'type' => 'date', 'required' => true, 'default' => '2024-01-31T23:59:59.999Z', 'placeholder' => 'End date', 'options' => []],
                    ['name' => '$location', 'type' => 'string', 'required' => true, 'default' => 'DC1', 'placeholder' => 'Location name', 'options' => []]
                ]),
                'description' => 'Analyze network traffic patterns by location and date range',
                'is_active' => 1, 'created_by' => null,
            ];
        }

        if ($zabbix) {
            $defs[] = [
                'tenant_id' => $tenantId, 'data_source_id' => $zabbix['id'],
                'name' => 'Zabbix Get Hosts',
                'endpoint' => 'https://zabbix.example.com/api_jsonrpc.php',
                'method' => 'POST', 'parameters' => '[]',
                'headers' => json_encode(['Content-Type' => 'application/json-rpc']),
                'auth_type' => 'none', 'auth_config' => null,
                'request_template' => json_encode([
                    'jsonrpc' => '2.0', 'method' => 'host.get',
                    'params' => ['output' => ['hostid','name','status'], 'selectGroups' => 'extend', 'sortfield' => 'name', 'search' => ['name' => '$hostname']],
                    'auth' => '$token', 'id' => 1
                ]),
                'variables' => json_encode([
                    ['name' => '$token', 'type' => 'string', 'required' => true, 'default' => '', 'placeholder' => 'Zabbix API token', 'options' => []],
                    ['name' => '$hostname', 'type' => 'string', 'required' => false, 'default' => '', 'placeholder' => 'Hostname to search', 'options' => []]
                ]),
                'description' => 'Fetch Zabbix hosts from a specific group',
                'is_active' => 1, 'created_by' => null,
            ];

            $defs[] = [
                'tenant_id' => $tenantId, 'data_source_id' => $zabbix['id'],
                'name' => 'Zabbix Get Problem Events',
                'endpoint' => 'https://zabbix.example.com/api_jsonrpc.php',
                'method' => 'POST', 'parameters' => '[]',
                'headers' => json_encode(['Content-Type' => 'application/json-rpc']),
                'auth_type' => 'none', 'auth_config' => null,
                'request_template' => json_encode([
                    'jsonrpc' => '2.0', 'method' => 'event.get',
                    'params' => ['output' => 'extend', 'selectRelatedObject' => 'extend', 'sortfield' => 'clock', 'sortorder' => 'DESC', 'time_from' => '$timeStart', 'time_till' => '$timeEnd', 'limit' => 500],
                    'auth' => '$token', 'id' => 2
                ]),
                'variables' => json_encode([
                    ['name' => '$token', 'type' => 'string', 'required' => true, 'default' => '', 'placeholder' => 'Zabbix API token', 'options' => []],
                    ['name' => '$timeStart', 'type' => 'integer', 'required' => true, 'default' => '1704067200', 'placeholder' => 'Unix timestamp start', 'options' => []],
                    ['name' => '$timeEnd', 'type' => 'integer', 'required' => true, 'default' => '1706745600', 'placeholder' => 'Unix timestamp end', 'options' => []]
                ]),
                'description' => 'Fetch problem/alert events from Zabbix within time range',
                'is_active' => 1, 'created_by' => null,
            ];
        }

        if ($forti) {
            $defs[] = [
                'tenant_id' => $tenantId, 'data_source_id' => $forti['id'],
                'name' => 'FortiGate Firewall Policies',
                'endpoint' => 'https://fortigate.example.com/api/v2/cmdb/firewall/policy',
                'method' => 'GET', 'parameters' => '[]',
                'headers' => '[]',
                'auth_type' => 'api_key', 'auth_config' => null,
                'request_template' => json_encode(['access_token' => '$apiToken', 'filter' => ['name' => '$policyName']]),
                'variables' => json_encode([
                    ['name' => '$apiToken', 'type' => 'string', 'required' => true, 'default' => '', 'placeholder' => 'FortiGate API token', 'options' => []],
                    ['name' => '$policyName', 'type' => 'string', 'required' => false, 'default' => '', 'placeholder' => 'Policy name filter', 'options' => []]
                ]),
                'description' => 'Fetch firewall policies from FortiGate',
                'is_active' => 1, 'created_by' => null,
            ];
        }

        return $defs;
    }
}
