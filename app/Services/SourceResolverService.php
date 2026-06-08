<?php

namespace App\Services;

use App\Models\ApiDefinition;
use App\Models\DataAnalysis;
use App\Models\DataManipulation;
use App\Models\DataSource;
use Illuminate\Support\Facades\Cache;

/**
 * Fetches raw row data from any Phase 4 source type:
 *   database    – execute a SELECT via DatabaseConnectionService
 *   api         – call ApiDefinition via ApiHttpService
 *   manipulation – run DataManipulation (API + transform)
 *   analysis    – run DataAnalysis recursively
 */
class SourceResolverService
{
    public function __construct(
        private DatabaseConnectionService $dbService,
        private ApiHttpService $httpService,
        private DataTransformationService $transformService,
        private DataAggregationService $aggregationService,
    ) {}

    /**
     * Resolve data rows for a given source_type / source_id.
     *
     * @param  string  $sourceType
     * @param  string  $sourceId
     * @param  array   $parameters  Runtime parameters (for API calls)
     * @return array{rows: array, columns: array, error: string|null}
     */
    public function resolve(string $sourceType, string $sourceId, array $parameters = []): array
    {
        try {
            return match ($sourceType) {
                'database'     => $this->resolveDatabase($sourceId),
                'api'          => $this->resolveApi($sourceId, $parameters),
                'manipulation' => $this->resolveManipulation($sourceId, $parameters),
                'analysis'     => $this->resolveAnalysis($sourceId, $parameters),
                default        => ['rows' => [], 'columns' => [], 'error' => "Unknown source type: $sourceType"],
            };
        } catch (\Throwable $e) {
            return ['rows' => [], 'columns' => [], 'error' => $e->getMessage()];
        }
    }

    // ── Source resolvers ──────────────────────────────────────────────────

    private function resolveDatabase(string $sourceId): array
    {
        // source_id for database type points to a DataSource; the caller passes
        // an SQL query via parameters. For DataAnalysis use, pass sql in meta.
        // Here we just return empty — DataAnalysis will override via its own logic.
        return ['rows' => [], 'columns' => [], 'error' => 'Database source requires an SQL query'];
    }

    private function resolveApi(string $sourceId, array $parameters): array
    {
        $def = ApiDefinition::findOrFail($sourceId);
        $config = $def->toArray();
        // Decrypt auth_config (already done via model accessor)
        $config['auth_config'] = $def->auth_config;

        $result = $this->httpService->execute($config, $parameters);
        if (!$result['ok']) {
            return ['rows' => [], 'columns' => [], 'error' => $result['message'] ?? 'API call failed'];
        }

        $body = $result['body'];
        $rows = $this->normalizeToRows($body);
        $columns = !empty($rows) ? array_keys($rows[0]) : [];

        return ['rows' => $rows, 'columns' => $columns, 'error' => null];
    }

    private function resolveManipulation(string $sourceId, array $parameters): array
    {
        $manipulation = DataManipulation::findOrFail($sourceId);
        if (!$manipulation->api_definition_id) {
            return ['rows' => [], 'columns' => [], 'error' => 'DataManipulation has no API definition linked'];
        }

        $upstream = $this->resolveApi($manipulation->api_definition_id, $parameters);
        if ($upstream['error']) return $upstream;

        $rules = $manipulation->transformation_rules ?? [];
        $rows  = $this->transformService->apply($upstream['rows'], $rules);
        $columns = !empty($rows) ? array_keys($rows[0]) : [];

        return ['rows' => $rows, 'columns' => $columns, 'error' => null];
    }

    private function resolveAnalysis(string $sourceId, array $parameters): array
    {
        $analysis = DataAnalysis::findOrFail($sourceId);

        // Get upstream data
        $upstream = $this->resolve($analysis->source_type, $analysis->source_id, $parameters);
        if ($upstream['error']) return $upstream;

        $rows = $this->aggregationService->run(
            $upstream['rows'],
            $analysis->filters ?? [],
            $analysis->aggregations ?? [],
            $analysis->group_by ?? [],
            $analysis->order_by ?? [],
        );

        $columns = !empty($rows) ? array_keys($rows[0]) : [];
        return ['rows' => $rows, 'columns' => $columns, 'error' => null];
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    /**
     * Normalize various API response shapes to a flat array of rows.
     */
    private function normalizeToRows(mixed $body): array
    {
        if (is_string($body)) {
            $decoded = json_decode($body, true);
            $body = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($body)) return [];

        // Already a list of rows
        if (array_is_list($body)) {
            return array_filter($body, fn ($item) => is_array($item));
        }

        // Look for common pagination wrappers: data, results, items, records
        foreach (['data', 'results', 'items', 'records'] as $key) {
            if (isset($body[$key]) && is_array($body[$key])) {
                return array_filter($body[$key], fn ($item) => is_array($item));
            }
        }

        // Single-object response — wrap as single row
        return [$body];
    }
}
