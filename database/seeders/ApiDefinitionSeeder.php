<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ApiDefinition;
use App\Models\DataSource;
use App\Models\Tenant;

class ApiDefinitionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first tenant (for seeding)
        $tenant = Tenant::first();
        if (!$tenant) {
            $this->command->error('No tenant found. Please seed tenants first.');
            return;
        }

        // Get data sources (should be created by DataSourceSeeder)
        $zabbixSource = DataSource::where('tenant_id', $tenant->id)->where('name', 'Zabbix Production')->first();
        $elasticsearchSource = DataSource::where('tenant_id', $tenant->id)->where('name', 'Elasticsearch/Wazuh')->first();
        $fortigateSource = DataSource::where('tenant_id', $tenant->id)->where('name', 'FortiGate Firewall')->first();

        if (!$elasticsearchSource) {
            $this->command->warn('Elasticsearch/Wazuh data source not found. Skipping Elasticsearch API definitions.');
        }
        if (!$zabbixSource) {
            $this->command->warn('Zabbix data source not found. Skipping Zabbix API definitions.');
        }
        if (!$fortigateSource) {
            $this->command->warn('FortiGate data source not found. Skipping FortiGate API definitions.');
        }

        // 1. Elasticsearch/Wazuh - Authentication Success Query
        if ($elasticsearchSource) {
            ApiDefinition::firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Wazuh Authentication Success Events'],
                [
                    'endpoint' => 'https://elasticsearch.example.com:9200/_search',
                    'method' => 'POST',
                    'auth_type' => 'basic',
                    'data_source_id' => $elasticsearchSource->id,
                    'description' => 'Query authentication success events from Wazuh within date range',
                    'is_active' => true,
                    'request_template' => [
                        'version' => true,
                        'size' => 100,
                        'query' => [
                            'bool' => [
                                'must' => [],
                                'filter' => [
                                    ['match_all' => []],
                                    ['match_phrase' => ['rule.groups' => 'authentication_success']],
                                    [
                                        'range' => [
                                            'timestamp' => [
                                                'gte' => '$dateStart',
                                                'lte' => '$dateEnd',
                                                'format' => 'strict_date_optional_time'
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'aggs' => [
                            '2' => [
                                'date_histogram' => [
                                    'field' => 'timestamp',
                                    'fixed_interval' => '$interval',
                                    'time_zone' => 'Asia/Jakarta',
                                    'min_doc_count' => 1
                                ]
                            ]
                        ]
                    ],
                    'variables' => [
                        [
                            'name' => '$dateStart',
                            'type' => 'date',
                            'required' => true,
                            'default' => '2024-01-01T00:00:00.000Z',
                            'placeholder' => 'e.g., 2024-01-01T00:00:00.000Z',
                            'options' => []
                        ],
                        [
                            'name' => '$dateEnd',
                            'type' => 'date',
                            'required' => true,
                            'default' => '2024-01-31T23:59:59.999Z',
                            'placeholder' => 'e.g., 2024-01-31T23:59:59.999Z',
                            'options' => []
                        ],
                        [
                            'name' => '$interval',
                            'type' => 'select',
                            'required' => false,
                            'default' => '1d',
                            'placeholder' => 'Time interval for histogram',
                            'options' => ['1h', '6h', '1d', '7d', '30d']
                        ]
                    ]
                ]
            );
        }

        // 2. Elasticsearch/Wazuh - Security Alert Query
        if ($elasticsearchSource) {
            ApiDefinition::firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Wazuh Security Alerts by Hostname'],
                [
                    'endpoint' => 'https://elasticsearch.example.com:9200/_search',
                    'method' => 'POST',
                    'auth_type' => 'basic',
                    'data_source_id' => $elasticsearchSource->id,
                    'description' => 'Query security alerts filtered by hostname and date range',
                    'is_active' => true,
                    'request_template' => [
                        'version' => true,
                        'size' => 500,
                        'query' => [
                            'bool' => [
                                'must' => [],
                                'filter' => [
                                    ['match_all' => []],
                                    ['match_phrase' => ['predecoder.hostname' => '$hostname']],
                                    ['exists' => ['field' => 'data.srcip']],
                                    [
                                        'range' => [
                                            'timestamp' => [
                                                'gte' => '$dateStart',
                                                'lte' => '$dateEnd',
                                                'format' => 'strict_date_optional_time'
                                            ]
                                        ]
                                    ]
                                ],
                                'must_not' => [
                                    ['match_phrase' => ['data.srcip' => '0.0.0.0']],
                                    ['match_phrase' => ['data.dstip' => '0.0.0.0']]
                                ]
                            ]
                        ],
                        'aggs' => [
                            'srcip_dist' => [
                                'terms' => [
                                    'field' => 'data.srcip',
                                    'size' => 100
                                ]
                            ]
                        ],
                        '_source' => ['excludes' => ['@timestamp']]
                    ],
                    'variables' => [
                        [
                            'name' => '$dateStart',
                            'type' => 'date',
                            'required' => true,
                            'default' => '2024-01-01T00:00:00.000Z',
                            'placeholder' => 'Start date in ISO8601 format',
                            'options' => []
                        ],
                        [
                            'name' => '$dateEnd',
                            'type' => 'date',
                            'required' => true,
                            'default' => '2024-01-31T23:59:59.999Z',
                            'placeholder' => 'End date in ISO8601 format',
                            'options' => []
                        ],
                        [
                            'name' => '$hostname',
                            'type' => 'string',
                            'required' => true,
                            'default' => 'server01',
                            'placeholder' => 'e.g., server01, web-server-02',
                            'options' => []
                        ]
                    ]
                ]
            );
        }

        // 3. Zabbix - Get Hosts
        if ($zabbixSource) {
            ApiDefinition::firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Zabbix Get Hosts'],
                [
                    'endpoint' => 'https://zabbix.example.com/api_jsonrpc.php',
                    'method' => 'POST',
                    'auth_type' => 'none',
                    'data_source_id' => $zabbixSource->id,
                    'description' => 'Fetch Zabbix hosts from a specific group',
                    'is_active' => true,
                    'request_template' => [
                        'jsonrpc' => '2.0',
                        'method' => 'host.get',
                        'params' => [
                            'output' => ['hostid', 'name', 'status'],
                            'selectGroups' => 'extend',
                            'sortfield' => 'name',
                            'search' => [
                                'name' => '$hostname'
                            ]
                        ],
                        'auth' => '$token',
                        'id' => 1
                    ],
                    'variables' => [
                        [
                            'name' => '$token',
                            'type' => 'string',
                            'required' => true,
                            'default' => '',
                            'placeholder' => 'Zabbix API token',
                            'options' => []
                        ],
                        [
                            'name' => '$hostname',
                            'type' => 'string',
                            'required' => false,
                            'default' => '',
                            'placeholder' => 'Hostname to search (optional)',
                            'options' => []
                        ]
                    ]
                ]
            );
        }

        // 4. Zabbix - Get Events
        if ($zabbixSource) {
            ApiDefinition::firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Zabbix Get Problem Events'],
                [
                    'endpoint' => 'https://zabbix.example.com/api_jsonrpc.php',
                    'method' => 'POST',
                    'auth_type' => 'none',
                    'data_source_id' => $zabbixSource->id,
                    'description' => 'Fetch problem/alert events from Zabbix within time range',
                    'is_active' => true,
                    'request_template' => [
                        'jsonrpc' => '2.0',
                        'method' => 'event.get',
                        'params' => [
                            'output' => 'extend',
                            'selectRelatedObject' => 'extend',
                            'sortfield' => 'clock',
                            'sortorder' => 'DESC',
                            'time_from' => '$timeStart',
                            'time_till' => '$timeEnd',
                            'limit' => 500
                        ],
                        'auth' => '$token',
                        'id' => 2
                    ],
                    'variables' => [
                        [
                            'name' => '$token',
                            'type' => 'string',
                            'required' => true,
                            'default' => '',
                            'placeholder' => 'Zabbix API token',
                            'options' => []
                        ],
                        [
                            'name' => '$timeStart',
                            'type' => 'integer',
                            'required' => true,
                            'default' => '1704067200',
                            'placeholder' => 'Unix timestamp (e.g., 1704067200 = 2024-01-01)',
                            'options' => []
                        ],
                        [
                            'name' => '$timeEnd',
                            'type' => 'integer',
                            'required' => true,
                            'default' => '1706745600',
                            'placeholder' => 'Unix timestamp (e.g., 1706745600 = 2024-02-01)',
                            'options' => []
                        ]
                    ]
                ]
            );
        }

        // 5. FortiGate - Get Firewall Policies
        if ($fortigateSource) {
            ApiDefinition::firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'FortiGate Firewall Policies'],
                [
                    'endpoint' => 'https://fortigate.example.com/api/v2/cmdb/firewall/policy',
                    'method' => 'GET',
                    'auth_type' => 'api_key',
                    'data_source_id' => $fortigateSource->id,
                    'description' => 'Fetch firewall policies from FortiGate',
                    'is_active' => true,
                    'request_template' => [
                        'access_token' => '$apiToken',
                        'filter' => [
                            'name' => '$policyName'
                        ]
                    ],
                    'variables' => [
                        [
                            'name' => '$apiToken',
                            'type' => 'string',
                            'required' => true,
                            'default' => '',
                            'placeholder' => 'FortiGate API token',
                            'options' => []
                        ],
                        [
                            'name' => '$policyName',
                            'type' => 'string',
                            'required' => false,
                            'default' => '',
                            'placeholder' => 'Policy name to filter (optional)',
                            'options' => []
                        ]
                    ]
                ]
            );
        }

        // 6. Elasticsearch - Network Traffic Analysis
        if ($elasticsearchSource) {
            ApiDefinition::firstOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Network Traffic Analysis'],
                [
                    'endpoint' => 'https://elasticsearch.example.com:9200/_search',
                    'method' => 'POST',
                    'auth_type' => 'basic',
                    'data_source_id' => $elasticsearchSource->id,
                    'description' => 'Analyze network traffic patterns by location and date range',
                    'is_active' => true,
                    'request_template' => [
                        'size' => 1000,
                        'query' => [
                            'bool' => [
                                'filter' => [
                                    [
                                        'match_phrase' => [
                                            'location' => '$location'
                                        ]
                                    ],
                                    [
                                        'range' => [
                                            'timestamp' => [
                                                'gte' => '$dateStart',
                                                'lte' => '$dateEnd'
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ],
                        'aggs' => [
                            'traffic_by_protocol' => [
                                'terms' => [
                                    'field' => 'network.protocol',
                                    'size' => 50
                                ],
                                'aggs' => [
                                    'bytes_sent' => [
                                        'sum' => [
                                            'field' => 'network.bytes_out'
                                        ]
                                    ],
                                    'bytes_received' => [
                                        'sum' => [
                                            'field' => 'network.bytes_in'
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ],
                    'variables' => [
                        [
                            'name' => '$dateStart',
                            'type' => 'date',
                            'required' => true,
                            'default' => '2024-01-01T00:00:00.000Z',
                            'placeholder' => 'Start date in ISO8601 format',
                            'options' => []
                        ],
                        [
                            'name' => '$dateEnd',
                            'type' => 'date',
                            'required' => true,
                            'default' => '2024-01-31T23:59:59.999Z',
                            'placeholder' => 'End date in ISO8601 format',
                            'options' => []
                        ],
                        [
                            'name' => '$location',
                            'type' => 'select',
                            'required' => true,
                            'default' => '/var/log/messages',
                            'placeholder' => 'Select log location',
                            'options' => ['/var/log/messages', '/var/log/secure', '/var/log/auth.log', '/var/log/nginx/access.log']
                        ]
                    ]
                ]
            );
        }

        $this->command->info('API Definitions seeded successfully!');
    }
}
