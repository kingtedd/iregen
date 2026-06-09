<?php

namespace App\Services;

class DataAggregationService
{
    /**
     * @param list<array<string, mixed>> $rows
     * @param list<array<string, mixed>> $filters
     * @param list<array<string, mixed>> $aggregations
     * @param list<string> $groupBy
     * @param list<array<string, mixed>> $orderBy
     * @return list<array<string, mixed>>
     */
    public function run(array $rows, array $filters = [], array $aggregations = [], array $groupBy = [], array $orderBy = []): array
    {
        $rows = $this->applyFilters($rows, $filters);

        if ($aggregations !== []) {
            $rows = $this->aggregate($rows, $aggregations, $groupBy);
        }

        if ($orderBy !== []) {
            $rows = $this->applyOrderBy($rows, $orderBy);
        }

        return array_values($rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<array<string, mixed>> $filters
     * @return list<array<string, mixed>>
     */
    private function applyFilters(array $rows, array $filters): array
    {
        foreach ($filters as $filter) {
            $field = $filter['field'] ?? null;
            $operator = (string) ($filter['operator'] ?? '=');
            $value = $filter['value'] ?? null;

            if (! is_string($field) || trim($field) === '') {
                continue;
            }

            $rows = array_values(array_filter($rows, function (array $row) use ($field, $operator, $value): bool {
                return $this->compare($row[$field] ?? null, $operator, $value);
            }));
        }

        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<array<string, mixed>> $aggregations
     * @param list<string> $groupBy
     * @return list<array<string, mixed>>
     */
    private function aggregate(array $rows, array $aggregations, array $groupBy): array
    {
        if ($groupBy === []) {
            return [$this->computeAggregates($rows, $aggregations)];
        }

        $groups = [];

        foreach ($rows as $row) {
            $groupKeyParts = [];

            foreach ($groupBy as $groupField) {
                $groupKeyParts[] = (string) ($row[$groupField] ?? '');
            }

            $groupKey = implode('|||', $groupKeyParts);
            $groups[$groupKey][] = $row;
        }

        $result = [];

        foreach ($groups as $groupRows) {
            if (! is_array($groupRows)) {
                continue;
            }

            $aggregateRow = $this->computeAggregates($groupRows, $aggregations);

            foreach ($groupBy as $groupField) {
                $aggregateRow[$groupField] = $groupRows[0][$groupField] ?? null;
            }

            $result[] = $aggregateRow;
        }

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<array<string, mixed>> $aggregations
     * @return array<string, mixed>
     */
    private function computeAggregates(array $rows, array $aggregations): array
    {
        $result = [];

        foreach ($aggregations as $aggregation) {
            $function = strtolower((string) ($aggregation['function'] ?? 'count'));
            $field = $aggregation['field'] ?? null;
            $alias = (string) ($aggregation['alias'] ?? ($function . ($field ? '_' . $field : '')));

            $values = [];
            if (is_string($field) && $field !== '') {
                foreach ($rows as $row) {
                    $values[] = $row[$field] ?? null;
                }
            }

            $result[$alias] = match ($function) {
                'count' => count($rows),
                'sum' => array_sum(array_map('floatval', $values)),
                'avg' => $values === [] ? null : array_sum(array_map('floatval', $values)) / max(1, count($values)),
                'min' => $values === [] ? null : min($values),
                'max' => $values === [] ? null : max($values),
                'first' => $values[0] ?? null,
                'last' => $values === [] ? null : $values[array_key_last($values)],
                'collect' => $values,
                default => null,
            };
        }

        return $result;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<array<string, mixed>> $orderBy
     * @return list<array<string, mixed>>
     */
    private function applyOrderBy(array $rows, array $orderBy): array
    {
        usort($rows, static function (array $a, array $b) use ($orderBy): int {
            foreach ($orderBy as $order) {
                $field = $order['field'] ?? null;
                $direction = strtolower((string) ($order['direction'] ?? 'asc'));

                if (! is_string($field) || trim($field) === '') {
                    continue;
                }

                $left = $a[$field] ?? null;
                $right = $b[$field] ?? null;

                $cmp = (is_numeric($left) && is_numeric($right))
                    ? ($left <=> $right)
                    : strcmp((string) $left, (string) $right);

                if ($cmp !== 0) {
                    return $direction === 'desc' ? -$cmp : $cmp;
                }
            }

            return 0;
        });

        return $rows;
    }

    private function compare(mixed $cell, string $operator, mixed $value): bool
    {
        return match (strtolower($operator)) {
            '=', '==' => $cell == $value,
            '!=', '<>' => $cell != $value,
            '>' => $cell > $value,
            '>=' => $cell >= $value,
            '<' => $cell < $value,
            '<=' => $cell <= $value,
            'contains' => str_contains((string) $cell, (string) $value),
            'starts', 'starts_with' => str_starts_with((string) $cell, (string) $value),
            'ends', 'ends_with' => str_ends_with((string) $cell, (string) $value),
            default => true,
        };
    }
}
