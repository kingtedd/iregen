<?php

namespace App\Services;

use App\Libraries\Uuid;
use App\Models\DataSourceModel;
use App\Models\FlowRunModel;
use App\Models\FlowRunSnapshotModel;

class ZabbixFlowService
{
    private ApiHttpService $http;
    private DataSourceModel $sources;
    private FlowRunModel $runs;
    private FlowRunSnapshotModel $snapshots;

    public function __construct(
        ?ApiHttpService $http = null,
        ?DataSourceModel $sources = null,
        ?FlowRunModel $runs = null,
        ?FlowRunSnapshotModel $snapshots = null,
    ) {
        $this->http = $http ?? new ApiHttpService();
        $this->sources = $sources ?? new DataSourceModel();
        $this->runs = $runs ?? new FlowRunModel();
        $this->snapshots = $snapshots ?? new FlowRunSnapshotModel();
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function runHostItemGraphFlow(string $tenantId, int $userId, array $input): array
    {
        $this->pruneExpiredRuns($tenantId);

        $token = trim((string) ($input['token'] ?? ''));
        $groupId = trim((string) ($input['group_id'] ?? ''));
        $endpoint = $this->resolveEndpoint($tenantId, $input);

        if ($token === '') {
            throw new \RuntimeException('token is required.');
        }

        if ($groupId === '') {
            throw new \RuntimeException('group_id is required.');
        }

        if ($endpoint === null || $endpoint === '') {
            throw new \RuntimeException('Zabbix endpoint is required (provide endpoint or valid data_source_id).');
        }

        $ttlMinutes = max(5, min(240, (int) ($input['ttl_minutes'] ?? 60)));
        $hostChunk = max(10, min(200, (int) ($input['host_chunk'] ?? 50)));
        $itemChunk = max(10, min(300, (int) ($input['item_chunk'] ?? 80)));

        $runId = Uuid::v4();
        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', strtotime('+' . $ttlMinutes . ' minutes'));

        $this->runs->insert([
            'id' => $runId,
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'flow_key' => 'zabbix-host-item-graph',
            'status' => 'running',
            'input_payload' => $this->runs->encodeJson([
                'group_id' => $groupId,
                'endpoint' => $endpoint,
                'ttl_minutes' => $ttlMinutes,
            ]),
            'started_at' => $now,
            'expires_at' => $expiresAt,
        ]);

        try {
            $hostsResponse = $this->callJsonRpc($endpoint, $token, 'host.get', [
                'output' => ['hostid', 'host', 'name', 'status'],
                'groupids' => [$groupId],
                'selectGroups' => ['groupid', 'name'],
                'sortfield' => 'name',
            ]);

            $hosts = $this->expectList($hostsResponse);
            $hostIds = array_values(array_unique(array_filter(array_map(
                static fn(array $row): string => (string) ($row['hostid'] ?? ''),
                $hosts
            ))));

            $this->saveSnapshot($runId, $tenantId, 'hosts_by_group', null, $hosts);

            $items = [];
            $itemIds = [];
            $itemsByHost = [];

            foreach (array_chunk($hostIds, $hostChunk) as $chunkHostIds) {
                $itemsResponse = $this->callJsonRpc($endpoint, $token, 'item.get', [
                    'output' => ['itemid', 'hostid', 'name', 'key_', 'lastvalue', 'units', 'value_type', 'status', 'state'],
                    'hostids' => $chunkHostIds,
                    'sortfield' => 'name',
                ]);

                $chunkItems = $this->expectList($itemsResponse);
                foreach ($chunkItems as $row) {
                    $itemId = (string) ($row['itemid'] ?? '');
                    $hostId = (string) ($row['hostid'] ?? '');

                    if ($itemId !== '') {
                        $itemIds[] = $itemId;
                    }

                    if ($hostId !== '') {
                        if (! isset($itemsByHost[$hostId])) {
                            $itemsByHost[$hostId] = [];
                        }

                        $itemsByHost[$hostId][] = $row;
                    }

                    $items[] = $row;
                }
            }

            $itemIds = array_values(array_unique($itemIds));

            $this->saveSnapshot($runId, $tenantId, 'items_by_host', null, $items);
            foreach ($itemsByHost as $hostId => $rows) {
                $this->saveSnapshot($runId, $tenantId, 'items_by_host_id', (string) $hostId, $rows);
            }

            $graphs = [];
            $graphsByItem = [];

            foreach (array_chunk($itemIds, $itemChunk) as $chunkItemIds) {
                $graphsResponse = $this->callJsonRpc($endpoint, $token, 'graph.get', [
                    'output' => ['graphid', 'name', 'width', 'height'],
                    'itemids' => $chunkItemIds,
                    'selectGraphItems' => ['itemid'],
                    'sortfield' => 'name',
                ]);

                $chunkGraphs = $this->expectList($graphsResponse);
                foreach ($chunkGraphs as $row) {
                    $graphItems = is_array($row['gitems'] ?? null) ? $row['gitems'] : [];

                    foreach ($graphItems as $gItem) {
                        $itemId = (string) ($gItem['itemid'] ?? '');
                        if ($itemId === '') {
                            continue;
                        }

                        if (! isset($graphsByItem[$itemId])) {
                            $graphsByItem[$itemId] = [];
                        }

                        $graphsByItem[$itemId][] = $row;
                    }

                    $graphs[] = $row;
                }
            }

            $this->saveSnapshot($runId, $tenantId, 'graphs_by_item', null, $graphs);
            foreach ($graphsByItem as $itemId => $rows) {
                $this->saveSnapshot($runId, $tenantId, 'graphs_by_item_id', (string) $itemId, $rows);
            }

            $summary = [
                'hosts_count' => count($hosts),
                'host_ids_count' => count($hostIds),
                'items_count' => count($items),
                'item_ids_count' => count($itemIds),
                'graphs_count' => count($graphs),
                'graphs_by_item_keys' => count($graphsByItem),
            ];

            $this->runs->update($runId, [
                'status' => 'completed',
                'summary_payload' => $this->runs->encodeJson($summary),
                'finished_at' => date('Y-m-d H:i:s'),
            ]);

            $run = $this->runs->find($runId);
            return $this->runs->normalizeRow($run) ?? [];
        } catch (\Throwable $exception) {
            $this->runs->update($runId, [
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'finished_at' => date('Y-m-d H:i:s'),
            ]);

            $run = $this->runs->find($runId);
            return $this->runs->normalizeRow($run) ?? [];
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    private function resolveEndpoint(string $tenantId, array $input): ?string
    {
        $direct = trim((string) ($input['endpoint'] ?? ''));
        if ($direct !== '') {
            return $direct;
        }

        $dataSourceId = trim((string) ($input['data_source_id'] ?? ''));
        if ($dataSourceId !== '') {
            $source = $this->sources
                ->where('tenant_id', $tenantId)
                ->where('id', $dataSourceId)
                ->where('deleted_at', null)
                ->first();

            $source = $this->sources->normalizeRow($source, true);
            if (! is_array($source)) {
                return null;
            }

            return $this->extractEndpointFromSource($source);
        }

        $source = $this->sources
            ->where('tenant_id', $tenantId)
            ->where('type', 'api')
            ->where('deleted_at', null)
            ->like('name', 'zabbix')
            ->orderBy('created_at', 'ASC')
            ->first();

        $source = $this->sources->normalizeRow($source, true);
        if (! is_array($source)) {
            return null;
        }

        return $this->extractEndpointFromSource($source);
    }

    /**
     * @param array<string, mixed> $source
     */
    private function extractEndpointFromSource(array $source): ?string
    {
        $config = is_array($source['config'] ?? null) ? $source['config'] : [];

        $endpoint = trim((string) ($config['endpoint'] ?? ''));
        if ($endpoint !== '') {
            return $endpoint;
        }

        $baseUrl = trim((string) ($config['base_url'] ?? ''));
        if ($baseUrl !== '') {
            return $baseUrl;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    private function callJsonRpc(string $endpoint, string $token, string $method, array $params): array
    {
        $payload = [
            'jsonrpc' => '2.0',
            'method' => $method,
            'params' => $params,
            'auth' => $token,
            'id' => random_int(1, 999999),
        ];

        $runtimeDefinition = [
            'endpoint' => $endpoint,
            'method' => 'POST',
            'headers' => [
                'Content-Type' => 'application/json-rpc',
                'Accept' => 'application/json',
            ],
            'auth_type' => 'none',
            'auth_config' => [],
        ];

        $result = $this->http->execute($runtimeDefinition, $payload);

        if (! ($result['ok'] ?? false)) {
            $message = (string) ($result['message'] ?? 'Request failed');
            throw new \RuntimeException($method . ' failed: ' . $message);
        }

        $body = $result['body'] ?? null;
        if (! is_array($body)) {
            throw new \RuntimeException($method . ' returned invalid response body.');
        }

        if (isset($body['error']) && is_array($body['error'])) {
            $message = (string) ($body['error']['data'] ?? ($body['error']['message'] ?? 'Unknown JSON-RPC error'));
            throw new \RuntimeException($method . ' error: ' . $message);
        }

        $rows = $body['result'] ?? [];

        return $this->expectList($rows);
    }

    /**
     * @param mixed $rows
     * @return array<int, array<string, mixed>>
     */
    private function expectList(mixed $rows): array
    {
        if (! is_array($rows)) {
            return [];
        }

        $result = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $result[] = $row;
            }
        }

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $payload
     */
    private function saveSnapshot(string $runId, string $tenantId, string $snapshotKey, ?string $itemRef, array $payload): void
    {
        $this->snapshots->insert([
            'id' => Uuid::v4(),
            'run_id' => $runId,
            'tenant_id' => $tenantId,
            'snapshot_key' => $snapshotKey,
            'item_ref' => $itemRef,
            'payload' => $this->snapshots->encodePayload($payload),
            'row_count' => count($payload),
        ]);
    }

    private function pruneExpiredRuns(string $tenantId): void
    {
        $expiredRunRows = $this->runs
            ->select('id')
            ->where('tenant_id', $tenantId)
            ->where('expires_at <', date('Y-m-d H:i:s'))
            ->where('deleted_at', null)
            ->findAll();

        if ($expiredRunRows === []) {
            return;
        }

        $expiredIds = [];
        foreach ($expiredRunRows as $row) {
            $id = (string) ($row['id'] ?? '');
            if ($id !== '') {
                $expiredIds[] = $id;
            }
        }

        if ($expiredIds === []) {
            return;
        }

        $this->snapshots->whereIn('run_id', $expiredIds)->delete();
        $this->runs->whereIn('id', $expiredIds)->delete();
    }
}
