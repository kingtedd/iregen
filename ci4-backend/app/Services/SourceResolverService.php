<?php

namespace App\Services;

use App\Models\ApiDefinitionModel;
use App\Models\DataAnalysisModel;
use App\Models\DataManipulationModel;
use App\Models\DataSourceModel;
use App\Models\TableViewModel;

class SourceResolverService
{
    private DatabaseConnectionService $dbService;
    private ApiRequestService $apiRequestService;
    private DataTransformationService $transformService;
    private DataAggregationService $aggregationService;

    private DataSourceModel $dataSourceModel;
    private ApiDefinitionModel $apiDefinitionModel;
    private DataManipulationModel $dataManipulationModel;
    private DataAnalysisModel $dataAnalysisModel;
    private TableViewModel $tableViewModel;

    public function __construct(
        ?DatabaseConnectionService $dbService = null,
        ?ApiRequestService $apiRequestService = null,
        ?DataTransformationService $transformService = null,
        ?DataAggregationService $aggregationService = null,
        ?DataSourceModel $dataSourceModel = null,
        ?ApiDefinitionModel $apiDefinitionModel = null,
        ?DataManipulationModel $dataManipulationModel = null,
        ?DataAnalysisModel $dataAnalysisModel = null,
        ?TableViewModel $tableViewModel = null,
    ) {
        $this->dbService = $dbService ?? new DatabaseConnectionService();
        $this->apiRequestService = $apiRequestService ?? new ApiRequestService();
        $this->transformService = $transformService ?? new DataTransformationService();
        $this->aggregationService = $aggregationService ?? new DataAggregationService();

        $this->dataSourceModel = $dataSourceModel ?? new DataSourceModel();
        $this->apiDefinitionModel = $apiDefinitionModel ?? new ApiDefinitionModel();
        $this->dataManipulationModel = $dataManipulationModel ?? new DataManipulationModel();
        $this->dataAnalysisModel = $dataAnalysisModel ?? new DataAnalysisModel();
        $this->tableViewModel = $tableViewModel ?? new TableViewModel();
    }

    /**
     * @param array<string, mixed> $parameters
     * @return array{rows: list<array<string, mixed>>, columns: list<string>, error: string|null}
     */
    public function resolve(string $sourceType, string $sourceId, array $parameters = []): array
    {
        try {
            return match (strtolower($sourceType)) {
                'database' => $this->resolveDatabase($sourceId, $parameters),
                'api' => $this->resolveApi($sourceId, $parameters),
                'manipulation' => $this->resolveManipulation($sourceId, $parameters),
                'analysis' => $this->resolveAnalysis($sourceId, $parameters),
                'table_view', 'table-view' => $this->resolveTableView($sourceId, $parameters),
                default => [
                    'rows' => [],
                    'columns' => [],
                    'error' => 'Unknown source type: ' . $sourceType,
                ],
            };
        } catch (\Throwable $exception) {
            return [
                'rows' => [],
                'columns' => [],
                'error' => $exception->getMessage(),
            ];
        }
    }

    /**
     * @param array<string, mixed> $parameters
     * @return array{rows: list<array<string, mixed>>, columns: list<string>, error: string|null}
     */
    private function resolveDatabase(string $sourceId, array $parameters): array
    {
        $source = $this->dataSourceModel->find($sourceId);
        $source = $this->dataSourceModel->normalizeRow($source, true);

        if ($source === null) {
            return [
                'rows' => [],
                'columns' => [],
                'error' => 'Data source not found.',
            ];
        }

        if (($source['type'] ?? null) !== 'database') {
            return [
                'rows' => [],
                'columns' => [],
                'error' => 'Source is not a database data source.',
            ];
        }

        $sql = trim((string) ($parameters['sql'] ?? $parameters['query'] ?? ''));
        if ($sql === '') {
            return [
                'rows' => [],
                'columns' => [],
                'error' => 'Database source requires sql in parameters.',
            ];
        }

        $result = $this->dbService->query($source['config'] ?? [], $sql);

        $rows = $result['rows'] ?? [];

        return [
            'rows' => is_array($rows) ? $rows : [],
            'columns' => $rows === [] ? [] : array_keys($rows[0]),
            'error' => null,
        ];
    }

    /**
     * @param array<string, mixed> $parameters
     * @return array{rows: list<array<string, mixed>>, columns: list<string>, error: string|null}
     */
    private function resolveApi(string $sourceId, array $parameters): array
    {
        $definition = $this->apiDefinitionModel->find($sourceId);
        $definition = $this->apiDefinitionModel->normalizeRow($definition, true);

        if ($definition === null) {
            return [
                'rows' => [],
                'columns' => [],
                'error' => 'API definition not found.',
            ];
        }

        $requestResult = $this->apiRequestService->executeRequest($definition, $parameters);

        if (! ($requestResult['ok'] ?? false)) {
            return [
                'rows' => [],
                'columns' => [],
                'error' => (string) ($requestResult['error'] ?? 'API request failed'),
            ];
        }

        $rows = $this->normalizeToRows($requestResult['body'] ?? null);

        return [
            'rows' => $rows,
            'columns' => $rows === [] ? [] : array_keys($rows[0]),
            'error' => null,
        ];
    }

    /**
     * @param array<string, mixed> $parameters
     * @return array{rows: list<array<string, mixed>>, columns: list<string>, error: string|null}
     */
    private function resolveManipulation(string $sourceId, array $parameters): array
    {
        $manipulation = $this->dataManipulationModel->find($sourceId);
        $manipulation = $this->dataManipulationModel->normalizeRow($manipulation);

        if ($manipulation === null) {
            return [
                'rows' => [],
                'columns' => [],
                'error' => 'Data manipulation not found.',
            ];
        }

        $apiDefinitionId = (string) ($manipulation['api_definition_id'] ?? '');
        if ($apiDefinitionId === '') {
            return [
                'rows' => [],
                'columns' => [],
                'error' => 'Data manipulation has no API definition linked.',
            ];
        }

        $upstream = $this->resolveApi($apiDefinitionId, $parameters);
        if ($upstream['error'] !== null) {
            return $upstream;
        }

        $rules = is_array($manipulation['transformation_rules'] ?? null)
            ? $manipulation['transformation_rules']
            : [];

        $rows = $this->transformService->apply($upstream['rows'], $rules);

        return [
            'rows' => $rows,
            'columns' => $rows === [] ? [] : array_keys($rows[0]),
            'error' => null,
        ];
    }

    /**
     * @param array<string, mixed> $parameters
     * @return array{rows: list<array<string, mixed>>, columns: list<string>, error: string|null}
     */
    private function resolveAnalysis(string $sourceId, array $parameters): array
    {
        $analysis = $this->dataAnalysisModel->find($sourceId);
        $analysis = $this->dataAnalysisModel->normalizeRow($analysis);

        if ($analysis === null) {
            return [
                'rows' => [],
                'columns' => [],
                'error' => 'Data analysis not found.',
            ];
        }

        $upstream = $this->resolve((string) $analysis['source_type'], (string) $analysis['source_id'], $parameters);
        if ($upstream['error'] !== null) {
            return $upstream;
        }

        $rows = $this->aggregationService->run(
            $upstream['rows'],
            is_array($analysis['filters'] ?? null) ? $analysis['filters'] : [],
            is_array($analysis['aggregations'] ?? null) ? $analysis['aggregations'] : [],
            is_array($analysis['group_by'] ?? null) ? $analysis['group_by'] : [],
            is_array($analysis['order_by'] ?? null) ? $analysis['order_by'] : [],
        );

        return [
            'rows' => $rows,
            'columns' => $rows === [] ? [] : array_keys($rows[0]),
            'error' => null,
        ];
    }

    /**
     * @param array<string, mixed> $parameters
     * @return array{rows: list<array<string, mixed>>, columns: list<string>, error: string|null}
     */
    private function resolveTableView(string $sourceId, array $parameters): array
    {
        $view = $this->tableViewModel->find($sourceId);
        $view = $this->tableViewModel->normalizeRow($view);

        if ($view === null) {
            return [
                'rows' => [],
                'columns' => [],
                'error' => 'Table view not found.',
            ];
        }

        $upstream = $this->resolve((string) $view['source_type'], (string) $view['source_id'], $parameters);
        if ($upstream['error'] !== null) {
            return $upstream;
        }

        $rows = $upstream['rows'];

        $defaultFilters = is_array($view['default_filters'] ?? null) ? $view['default_filters'] : [];
        if ($defaultFilters !== []) {
            $rows = $this->aggregationService->run($rows, $defaultFilters, [], [], []);
        }

        $columns = [];
        $configuredColumns = is_array($view['columns'] ?? null) ? $view['columns'] : [];

        if ($configuredColumns !== []) {
            foreach ($configuredColumns as $column) {
                if (is_array($column) && isset($column['key']) && is_string($column['key'])) {
                    $columns[] = $column['key'];
                }
            }
        }

        if ($columns === []) {
            $columns = $rows === [] ? [] : array_keys($rows[0]);
        }

        return [
            'rows' => $rows,
            'columns' => $columns,
            'error' => null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function normalizeToRows(mixed $body): array
    {
        if (is_string($body)) {
            $decoded = json_decode($body, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $body = $decoded;
            }
        }

        if (! is_array($body)) {
            return [];
        }

        if (array_is_list($body)) {
            $rows = [];

            foreach ($body as $item) {
                if (is_array($item)) {
                    $rows[] = $item;
                }
            }

            return $rows;
        }

        foreach (['data', 'results', 'items', 'records'] as $key) {
            $value = $body[$key] ?? null;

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

        return [$body];
    }
}
