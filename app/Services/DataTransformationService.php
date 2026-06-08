<?php

namespace App\Services;

/**
 * Applies transformation rules to an array of data rows.
 *
 * Supported rule types:
 *   rename      – rename a field key
 *   filter      – keep rows matching a condition
 *   cast        – cast a field to string|int|float|bool
 *   compute     – add a new field via simple expression (add/subtract/multiply/divide two fields or constants)
 *   exclude     – remove a field from each row
 *   limit       – keep only the first N rows
 *   sort        – sort rows by a field (asc|desc)
 */
class DataTransformationService
{
    /**
     * Apply a list of transformation rules to dataset rows.
     *
     * @param  array  $rows   Array of associative arrays (each row)
     * @param  array  $rules  Array of rule objects
     * @return array  Transformed rows
     */
    public function apply(array $rows, array $rules): array
    {
        foreach ($rules as $rule) {
            $type = $rule['type'] ?? null;
            $rows = match ($type) {
                'rename'  => $this->rename($rows, $rule),
                'filter'  => $this->filter($rows, $rule),
                'cast'    => $this->cast($rows, $rule),
                'compute' => $this->compute($rows, $rule),
                'exclude' => $this->exclude($rows, $rule),
                'limit'   => $this->limit($rows, $rule),
                'sort'    => $this->sort($rows, $rule),
                default   => $rows,
            };
        }
        return array_values($rows);
    }

    // ── Rule implementations ──────────────────────────────────────────────

    private function rename(array $rows, array $rule): array
    {
        $from = $rule['field'] ?? null;
        $to   = $rule['new_name'] ?? null;
        if (!$from || !$to) return $rows;

        return array_map(function ($row) use ($from, $to) {
            if (array_key_exists($from, $row)) {
                $row[$to] = $row[$from];
                unset($row[$from]);
            }
            return $row;
        }, $rows);
    }

    private function filter(array $rows, array $rule): array
    {
        $field    = $rule['field']    ?? null;
        $operator = $rule['operator'] ?? '=';
        $value    = $rule['value']    ?? null;
        if (!$field) return $rows;

        return array_filter($rows, function ($row) use ($field, $operator, $value) {
            $cellValue = $row[$field] ?? null;
            return $this->compare($cellValue, $operator, $value);
        });
    }

    private function cast(array $rows, array $rule): array
    {
        $field = $rule['field'] ?? null;
        $type  = $rule['cast_type'] ?? 'string';
        if (!$field) return $rows;

        return array_map(function ($row) use ($field, $type) {
            if (array_key_exists($field, $row)) {
                $row[$field] = match ($type) {
                    'int'    => (int)   $row[$field],
                    'float'  => (float) $row[$field],
                    'bool'   => (bool)  $row[$field],
                    default  => (string)$row[$field],
                };
            }
            return $row;
        }, $rows);
    }

    private function compute(array $rows, array $rule): array
    {
        $output    = $rule['output']    ?? null;
        $operation = $rule['operation'] ?? 'add';
        $left      = $rule['left']      ?? null;   // field name or constant
        $right     = $rule['right']     ?? null;
        if (!$output) return $rows;

        return array_map(function ($row) use ($output, $operation, $left, $right) {
            $a = is_numeric($left)  ? (float) $left  : (float) ($row[$left]  ?? 0);
            $b = is_numeric($right) ? (float) $right : (float) ($row[$right] ?? 0);

            $row[$output] = match ($operation) {
                'add'      => $a + $b,
                'subtract' => $a - $b,
                'multiply' => $a * $b,
                'divide'   => $b != 0 ? $a / $b : null,
                default    => null,
            };
            return $row;
        }, $rows);
    }

    private function exclude(array $rows, array $rule): array
    {
        $field = $rule['field'] ?? null;
        if (!$field) return $rows;

        return array_map(function ($row) use ($field) {
            unset($row[$field]);
            return $row;
        }, $rows);
    }

    private function limit(array $rows, array $rule): array
    {
        $n = (int) ($rule['count'] ?? 100);
        return array_slice($rows, 0, $n);
    }

    private function sort(array $rows, array $rule): array
    {
        $field     = $rule['field']     ?? null;
        $direction = strtolower($rule['direction'] ?? 'asc');
        if (!$field) return $rows;

        usort($rows, function ($a, $b) use ($field, $direction) {
            $av = $a[$field] ?? null;
            $bv = $b[$field] ?? null;
            $cmp = is_numeric($av) && is_numeric($bv)
                ? $av <=> $bv
                : strcmp((string) $av, (string) $bv);
            return $direction === 'desc' ? -$cmp : $cmp;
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
