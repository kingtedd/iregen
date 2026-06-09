<?php

namespace App\Services;

use App\Libraries\Uuid;
use App\Models\ApiDefinitionModel;
use App\Models\FlowRunModel;
use App\Models\FlowRunSnapshotModel;

class FlowOrchestrationService
{
    private ApiDefinitionModel $definitions;
    private ApiRequestService $requestService;
    private FlowRunModel $runs;
    private FlowRunSnapshotModel $snapshots;

    public function __construct(
        ?ApiDefinitionModel $definitions = null,
        ?ApiRequestService $requestService = null,
        ?FlowRunModel $runs = null,
        ?FlowRunSnapshotModel $snapshots = null,
    ) {
        $this->definitions = $definitions ?? new ApiDefinitionModel();
        $this->requestService = $requestService ?? new ApiRequestService();
        $this->runs = $runs ?? new FlowRunModel();
        $this->snapshots = $snapshots ?? new FlowRunSnapshotModel();
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function run(string $tenantId, int $userId, array $input): array
    {
        $this->pruneExpiredRuns($tenantId);

        $steps = is_array($input['steps'] ?? null) ? $input['steps'] : [];
        if ($steps === []) {
            throw new \RuntimeException('steps is required and must be a non-empty array.');
        }

        $flowKey = trim((string) ($input['flow_key'] ?? 'generic-orchestration'));
        if ($flowKey === '') {
            $flowKey = 'generic-orchestration';
        }

        $ttlMinutes = max(5, min(240, (int) ($input['ttl_minutes'] ?? 60)));
        $runId = Uuid::v4();
        $now = date('Y-m-d H:i:s');

        // Input is optional - can be empty if all parameters are defined in API definitions
        $contextInput = is_array($input['input'] ?? null)
            ? $input['input']
            : (is_array($input['parameters'] ?? null) ? $input['parameters'] : []);

        $this->runs->insert([
            'id' => $runId,
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'flow_key' => $flowKey,
            'status' => 'running',
            'input_payload' => $this->runs->encodeJson([
                'input' => $contextInput,
                'steps_count' => count($steps),
            ]),
            'started_at' => $now,
            'expires_at' => date('Y-m-d H:i:s', strtotime('+' . $ttlMinutes . ' minutes')),
        ]);

        try {
            $context = [
                'input' => $contextInput,
                'steps' => [],
            ];

            $summarySteps = [];

            foreach ($steps as $index => $step) {
                if (! is_array($step)) {
                    throw new \RuntimeException('Each step must be an object.');
                }

                $stepKey = trim((string) ($step['key'] ?? 'step_' . ($index + 1)));
                if ($stepKey === '') {
                    $stepKey = 'step_' . ($index + 1);
                }

                $stepOutput = $this->runStep($tenantId, $step, $stepKey, $context, $runId);
                $context['steps'][$stepKey] = $stepOutput;

                $summarySteps[] = [
                    'key' => $stepKey,
                    'count' => (int) ($stepOutput['count'] ?? 0),
                    'iterations' => (int) ($stepOutput['iterations'] ?? 1),
                ];
            }

            $summary = [
                'flow_key' => $flowKey,
                'steps' => $summarySteps,
                'steps_count' => count($summarySteps),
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

    public function getRun(string $tenantId, string $runId): ?array
    {
        $row = $this->runs
            ->where('tenant_id', $tenantId)
            ->where('id', $runId)
            ->where('deleted_at', null)
            ->first();

        return $this->runs->normalizeRow($row);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getSnapshots(string $tenantId, string $runId, string $snapshotKey, ?string $itemRef = null, int $limit = 50): array
    {
        $builder = $this->snapshots
            ->where('tenant_id', $tenantId)
            ->where('run_id', $runId)
            ->where('snapshot_key', $snapshotKey)
            ->orderBy('created_at', 'DESC')
            ->limit(max(1, min(500, $limit)));

        if ($itemRef !== null && $itemRef !== '') {
            $builder->where('item_ref', $itemRef);
        }

        $rows = $builder->findAll();
        return $this->snapshots->normalizeRows($rows);
    }

    public function deleteRun(string $tenantId, string $runId): bool
    {
        $existing = $this->runs
            ->where('tenant_id', $tenantId)
            ->where('id', $runId)
            ->where('deleted_at', null)
            ->first();

        if ($existing === null) {
            return false;
        }

        $this->snapshots
            ->where('tenant_id', $tenantId)
            ->where('run_id', $runId)
            ->delete();

        $this->runs->delete($runId);

        return true;
    }

    /**
     * Test a single step without saving to database
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function testSingleStep(string $tenantId, array $input): array
    {
        $step = $input['step'] ?? null;
        if (!is_array($step)) {
            throw new \RuntimeException('step is required and must be an object.');
        }

        $stepKey = trim((string) ($step['key'] ?? 'test_step'));
        if ($stepKey === '') {
            $stepKey = 'test_step';
        }

        // Build context from previous steps if provided
        $context = [
            'input' => is_array($input['context_input'] ?? null) ? $input['context_input'] : [],
            'steps' => is_array($input['previous_steps'] ?? null) ? $input['previous_steps'] : [],
        ];

        $startTime = microtime(true);
        
        try {
            $stepOutput = $this->runStep($tenantId, $step, $stepKey, $context, 'test-run');
            $latencyMs = (int) round((microtime(true) - $startTime) * 1000);

            return [
                'ok' => true,
                'step_key' => $stepKey,
                'latency_ms' => $latencyMs,
                'count' => (int) ($stepOutput['count'] ?? 0),
                'iterations' => (int) ($stepOutput['iterations'] ?? 1),
                'rows' => $stepOutput['rows'] ?? [],
                'body' => $stepOutput['body'] ?? null,
            ];
        } catch (\Throwable $exception) {
            $latencyMs = (int) round((microtime(true) - $startTime) * 1000);
            
            return [
                'ok' => false,
                'step_key' => $stepKey,
                'latency_ms' => $latencyMs,
                'error' => $exception->getMessage(),
            ];
        }
    }

    /**
     * @param array<string, mixed> $step
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function runStep(string $tenantId, array $step, string $stepKey, array $context, string $runId): array
    {
        $apiDefinitionId = trim((string) ($step['api_definition_id'] ?? ''));
        if ($apiDefinitionId === '') {
            throw new \RuntimeException('api_definition_id is required for step ' . $stepKey . '.');
        }

        $definition = $this->definitions
            ->where('tenant_id', $tenantId)
            ->where('id', $apiDefinitionId)
            ->where('deleted_at', null)
            ->first();

        if (! (bool) ($step['allow_inactive'] ?? false)) {
            $definition = ($definition !== null && (int) ($definition['is_active'] ?? 0) === 1) ? $definition : null;
        }

        if ($definition === null) {
            throw new \RuntimeException('API definition not found or inactive for step ' . $stepKey . '.');
        }

        $definition = $this->definitions->normalizeRow($definition, true);
        if (! is_array($definition)) {
            throw new \RuntimeException('Invalid API definition for step ' . $stepKey . '.');
        }

        $foreachPath = trim((string) ($step['foreach'] ?? ''));
        if ($foreachPath === '') {
            return $this->runSingleStep($definition, $step, $stepKey, $context, $runId, $tenantId);
        }

        return $this->runForeachStep($definition, $step, $stepKey, $context, $runId, $tenantId, $foreachPath);
    }

    /**
     * @param array<string, mixed> $definition
     * @param array<string, mixed> $step
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function runSingleStep(array $definition, array $step, string $stepKey, array $context, string $runId, string $tenantId): array
    {
        $stepParams = is_array($step['parameters'] ?? null) ? $step['parameters'] : [];
        $resolvedParams = $this->resolveTemplate($stepParams, $context);

        $inputContext = is_array($context['input'] ?? null) ? $context['input'] : [];
        $parameters = array_replace($inputContext, is_array($resolvedParams) ? $resolvedParams : []);

        $result = $this->requestService->executeRequest($definition, $parameters);
        if (! (bool) ($result['ok'] ?? false)) {
            $message = (string) ($result['error'] ?? 'Request failed');
            throw new \RuntimeException('Step ' . $stepKey . ' failed: ' . $message);
        }

        $body = $result['body'] ?? null;
        $rows = $this->normalizeToRows($body);

        $this->saveSnapshot($runId, $tenantId, $stepKey, null, $rows);
        $this->saveRawSnapshot($runId, $tenantId, $stepKey . '__raw', null, $body);

        return [
            'ok' => true,
            'status' => $result['status'] ?? null,
            'latency_ms' => $result['latency_ms'] ?? null,
            'count' => count($rows),
            'iterations' => 1,
            'rows' => $rows,
            'body' => $body,
        ];
    }

    /**
     * @param array<string, mixed> $definition
     * @param array<string, mixed> $step
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function runForeachStep(array $definition, array $step, string $stepKey, array $context, string $runId, string $tenantId, string $foreachPath): array
    {
        $collection = $this->readPath($context, $foreachPath);
        if (! is_array($collection)) {
            $collection = [];
        }

        $itemVar = trim((string) ($step['item_var'] ?? 'item'));
        if ($itemVar === '') {
            $itemVar = 'item';
        }

        $itemRefPath = trim((string) ($step['item_ref_path'] ?? ''));
        $stepParams = is_array($step['parameters'] ?? null) ? $step['parameters'] : [];
        $inputContext = is_array($context['input'] ?? null) ? $context['input'] : [];

        $allRows = [];
        $allBodies = [];
        $iteration = 0;

        foreach ($collection as $index => $item) {
            $iterationContext = $context;
            $iterationContext[$itemVar] = $item;
            $iterationContext['item'] = $item;
            $iterationContext['index'] = $index;

            $resolvedParams = $this->resolveTemplate($stepParams, $iterationContext);
            $parameters = array_replace($inputContext, is_array($resolvedParams) ? $resolvedParams : []);

            $result = $this->requestService->executeRequest($definition, $parameters);
            if (! (bool) ($result['ok'] ?? false)) {
                $message = (string) ($result['error'] ?? 'Request failed');
                throw new \RuntimeException('Step ' . $stepKey . ' iteration ' . $index . ' failed: ' . $message);
            }

            $body = $result['body'] ?? null;
            $rows = $this->normalizeToRows($body);

            $itemRef = null;
            if ($itemRefPath !== '') {
                $refValue = $this->readPath($item, $itemRefPath);
                if (is_scalar($refValue)) {
                    $itemRef = (string) $refValue;
                }
            }

            $this->saveSnapshot($runId, $tenantId, $stepKey, $itemRef, $rows);

            $allRows = array_merge($allRows, $rows);
            $allBodies[] = [
                'index' => $index,
                'item_ref' => $itemRef,
                'body' => $body,
                'count' => count($rows),
            ];
            $iteration++;
        }

        $this->saveSnapshot($runId, $tenantId, $stepKey . '__all', null, $allRows);
        $this->saveRawSnapshot($runId, $tenantId, $stepKey . '__raw', null, $allBodies);

        return [
            'ok' => true,
            'count' => count($allRows),
            'iterations' => $iteration,
            'rows' => $allRows,
            'body' => $allBodies,
        ];
    }

    /**
     * @param mixed $payload
     * @return list<array<string, mixed>>
     */
    private function normalizeToRows(mixed $payload): array
    {
        if (! is_array($payload)) {
            return [];
        }

        if (array_is_list($payload)) {
            $rows = [];
            foreach ($payload as $item) {
                if (is_array($item)) {
                    $rows[] = $item;
                }
            }

            return $rows;
        }

        foreach (['data', 'result', 'results', 'items', 'records'] as $key) {
            $value = $payload[$key] ?? null;
            if (is_array($value)) {
                if (array_is_list($value)) {
                    $rows = [];
                    foreach ($value as $item) {
                        if (is_array($item)) {
                            $rows[] = $item;
                        }
                    }

                    return $rows;
                }

                return [$value];
            }
        }

        return [$payload];
    }

    private function resolveTemplate(mixed $value, array $context): mixed
    {
        if (is_array($value)) {
            $result = [];
            foreach ($value as $key => $item) {
                $result[$key] = $this->resolveTemplate($item, $context);
            }

            return $result;
        }

        if (! is_string($value)) {
            return $value;
        }

        if (preg_match('/^\{\{\s*([^}]+)\s*\}\}$/', $value, $match)) {
            return $this->readPath($context, trim($match[1]));
        }

        return preg_replace_callback('/\{\{\s*([^}]+)\s*\}\}/', function (array $match) use ($context): string {
            $resolved = $this->readPath($context, trim($match[1]));
            if (is_scalar($resolved)) {
                return (string) $resolved;
            }

            if ($resolved === null) {
                return '';
            }

            return json_encode($resolved);
        }, $value) ?? $value;
    }

    private function readPath(mixed $source, string $path): mixed
    {
        if ($path === '') {
            return $source;
        }

        $segments = explode('.', $path);
        $current = $source;

        foreach ($segments as $segment) {
            $segment = trim($segment);
            if ($segment === '') {
                return null;
            }

            if (is_array($current)) {
                if (array_key_exists($segment, $current)) {
                    $current = $current[$segment];
                    continue;
                }

                if (ctype_digit($segment)) {
                    $index = (int) $segment;
                    if (array_key_exists($index, $current)) {
                        $current = $current[$index];
                        continue;
                    }
                }
            }

            return null;
        }

        return $current;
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

    private function saveRawSnapshot(string $runId, string $tenantId, string $snapshotKey, ?string $itemRef, mixed $payload): void
    {
        $rows = [];
        if (is_array($payload)) {
            $rows = array_is_list($payload) ? $payload : [$payload];
        }

        $this->snapshots->insert([
            'id' => Uuid::v4(),
            'run_id' => $runId,
            'tenant_id' => $tenantId,
            'snapshot_key' => $snapshotKey,
            'item_ref' => $itemRef,
            'payload' => $this->snapshots->encodePayload($rows),
            'row_count' => count($rows),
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
