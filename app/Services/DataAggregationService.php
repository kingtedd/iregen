<?php

namespace App\Services;

/**
 * Applies filter + aggregation logic to an in-memory dataset.
 *
 * Supported filter operators: =, !=, >, >=, <, <=, contains, starts, ends
 * Supported aggregation functions: count, sum, avg, min, max, first, last, collect
 */
class DataAggregationService
{
    /**
     * Apply filters then optional group_by + aggregations to rows.
     *
     * @param  array  $rows
     * @param  array  $filters      Array of {field, operator, value}
     * @param  array  $aggregations Array of {function, field, alias}
     * @param  array  $groupBy      Array of field names to group by
     * @param  array  $orderBy      Array of {field, direction}
     * @return array  Result rows
     */
    public function run(array $rows, array $filters = [], array $aggregations = [], array $groupBy = [], array $orderBy = []): array
    {
        // 1. Filter
        $rows = $this->applyFilters($rows, $filters);

        // 2. Group + aggregate (or just aggregate on whole set)
        if (!empty($aggregations)) {
            $rows = $this->aggregate($rows, $aggregations, $groupBy);
        }

        // 3. Order
        if (!empty($orderBy)) {
            $rows = $this->applyOrderBy($rows, $orderBy);
        }

        return array_values($rows);
    }

    // ── Filters ───────────────────────────────────────────────────────────

    private function applyFilters(array $rows, array $filters): array
    {
        foreach ($filters as $f) {
            $field    = $f['field']    ?? null;
            $operator = $f['operator'] ?? '=';
            $value    = $f['value']    ?? null;
            if (!$field) continue;

            $rows = array_filter($rows, fn ($row) => $this->compare($row[$field] ?? null, $operator, $value));
        }
        return $rows;
    }

    // ── Aggregation ───────────────────────────────────────────────────────

    private function aggregate(array $rows, array $aggregations, array $groupBy): array
    {
        if (empty($groupBy)) {
            return [$this->computeAggregates($rows, $aggregations)];
        }

        // Group rows
        $groups = [];
        foreach ($rows as $row) {
            $key = implode('|||', array_map(fn ($g) => $row[$g] ?? '', $groupBy));
            $groups[$key][] = $row;
        }

        $result = [];
        foreach ($groups as $groupRows) {
            $agg = $this->computeAggregates($groupRows, $aggregations);
            // Attach group key fields from first row
            foreach ($groupBy as $g) {
                $agg[$g] = $groupRows[0][$g] ?? null;
            }
            $result[] = $agg;
        }
        return $result;
    }

    private function computeAggregates(array $rows, array $aggregations): array
    {
        $result = [];
        foreach ($aggregations as $agg) {
            $fn    = $agg['function'] ?? 'count';
            $field = $agg['field']    ?? null;
            $alias = $agg['alias']    ?? ($fn . ($field ? "_$field" : ''));

            $values = $field ? array_column($rows, $field) : [];

            $result[$alias] = match ($fn) {
                'count'   => count($rows),
                'sum'     => array_sum(array_map('floatval', $values)),
                'avg'     => count($values) > 0 ? array_sum(array_map('floatval', $values)) / count($values) : null,
                'min'     => count($values) > 0 ? min($values) : null,
                'max'     => count($values) > 0 ? max($values) : null,
                'first'   => $values[0]              ?? null,
                'last'    => end($values) ?: null,
                'collect' => $values,
                default   => null,
            };
        }
        return $result;
    }

    // ── Order ─────────────────────────────────────────────────────────────

    private function applyOrderBy(array $rows, array $orderBy): array
    {
        usort($rows, function ($a, $b) use ($orderBy) {
            foreach ($orderBy as $o) {
                $field = $o['field'] ?? null;
                $dir   = strtolower($o['direction'] ?? 'asc');
                if (!$field) continue;

                $av = $a[$field] ?? null;
                $bv = $b[$field] ?? null;
                $cmp = is_numeric($av) && is_numeric($bv)
                    ? $av <=> $bv
                    : strcmp((string) $av, (string) $bv);

                if ($cmp !== 0) return $dir === 'desc' ? -$cmp : $cmp;
            }
            return 0;
        });
        return $rows;
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function compare(mixed $cell, string $operator, mixed $value): bool
    {
        return match ($operator) {
            '=', '=='  => $cell == $value,
            '!='       => $cell != $value,
            '>'        => $cell >  $value,
            '>='       => $cell >= $value,
            '<'        => $cell <  $value,
            '<='       => $cell <= $value,
            'contains' => str_contains((string) $cell, (string) $value),
            'starts'   => str_starts_with((string) $cell, (string) $value),
            'ends'     => str_ends_with((string) $cell, (string) $value),
            default    => true,
        };
    }
}
