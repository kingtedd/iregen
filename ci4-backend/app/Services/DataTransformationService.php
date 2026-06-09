<?php

namespace App\Services;

class DataTransformationService
{
    /**
     * @param list<array<string, mixed>> $rows
     * @param list<array<string, mixed>> $rules
     * @return list<array<string, mixed>>
     */
    public function apply(array $rows, array $rules): array
    {
        foreach ($rules as $rule) {
            $type = strtolower((string) ($rule['type'] ?? ''));

            $rows = match ($type) {
                'rename' => $this->rename($rows, $rule),
                'filter' => $this->filter($rows, $rule),
                'cast' => $this->cast($rows, $rule),
                'compute' => $this->compute($rows, $rule),
                'exclude' => $this->exclude($rows, $rule),
                'limit' => $this->limit($rows, $rule),
                'sort' => $this->sort($rows, $rule),
                default => $rows,
            };
        }

        return array_values($rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $rule
     * @return list<array<string, mixed>>
     */
    private function rename(array $rows, array $rule): array
    {
        $from = $rule['field'] ?? ($rule['old'] ?? null);
        $to = $rule['new_name'] ?? ($rule['new'] ?? null);

        if (! is_string($from) || trim($from) === '' || ! is_string($to) || trim($to) === '') {
            return $rows;
        }

        return array_map(static function (array $row) use ($from, $to): array {
            if (array_key_exists($from, $row)) {
                $row[$to] = $row[$from];
                unset($row[$from]);
            }

            return $row;
        }, $rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $rule
     * @return list<array<string, mixed>>
     */
    private function filter(array $rows, array $rule): array
    {
        $field = $rule['field'] ?? null;
        $operator = (string) ($rule['operator'] ?? '=');
        $value = $rule['value'] ?? null;

        if (! is_string($field) || trim($field) === '') {
            return $rows;
        }

        return array_values(array_filter($rows, function (array $row) use ($field, $operator, $value): bool {
            $cell = $row[$field] ?? null;
            return $this->compare($cell, $operator, $value);
        }));
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $rule
     * @return list<array<string, mixed>>
     */
    private function cast(array $rows, array $rule): array
    {
        $field = $rule['field'] ?? null;
        $castType = strtolower((string) ($rule['cast_type'] ?? ($rule['to'] ?? 'string')));

        if (! is_string($field) || trim($field) === '') {
            return $rows;
        }

        return array_map(static function (array $row) use ($field, $castType): array {
            if (! array_key_exists($field, $row)) {
                return $row;
            }

            $row[$field] = match ($castType) {
                'int', 'integer' => (int) $row[$field],
                'float', 'double' => (float) $row[$field],
                'bool', 'boolean' => filter_var($row[$field], FILTER_VALIDATE_BOOLEAN),
                default => (string) $row[$field],
            };

            return $row;
        }, $rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $rule
     * @return list<array<string, mixed>>
     */
    private function compute(array $rows, array $rule): array
    {
        $output = $rule['output'] ?? null;
        $operation = strtolower((string) ($rule['operation'] ?? 'add'));
        $left = $rule['left'] ?? null;
        $right = $rule['right'] ?? null;

        if (! is_string($output) || trim($output) === '') {
            return $rows;
        }

        return array_map(static function (array $row) use ($output, $operation, $left, $right): array {
            $a = is_numeric($left) ? (float) $left : (float) ($row[(string) $left] ?? 0);
            $b = is_numeric($right) ? (float) $right : (float) ($row[(string) $right] ?? 0);

            $row[$output] = match ($operation) {
                'add' => $a + $b,
                'subtract' => $a - $b,
                'multiply' => $a * $b,
                'divide' => $b != 0.0 ? $a / $b : null,
                default => null,
            };

            return $row;
        }, $rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $rule
     * @return list<array<string, mixed>>
     */
    private function exclude(array $rows, array $rule): array
    {
        $field = $rule['field'] ?? null;
        $fields = $rule['fields'] ?? null;

        $remove = [];
        if (is_string($field) && trim($field) !== '') {
            $remove[] = $field;
        }

        if (is_array($fields)) {
            foreach ($fields as $candidate) {
                if (is_string($candidate) && trim($candidate) !== '') {
                    $remove[] = $candidate;
                }
            }
        }

        $remove = array_values(array_unique($remove));
        if ($remove === []) {
            return $rows;
        }

        return array_map(static function (array $row) use ($remove): array {
            foreach ($remove as $column) {
                unset($row[$column]);
            }

            return $row;
        }, $rows);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $rule
     * @return list<array<string, mixed>>
     */
    private function limit(array $rows, array $rule): array
    {
        $count = (int) ($rule['count'] ?? 100);
        return array_slice($rows, 0, max(0, $count));
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, mixed> $rule
     * @return list<array<string, mixed>>
     */
    private function sort(array $rows, array $rule): array
    {
        $field = $rule['field'] ?? null;
        $direction = strtolower((string) ($rule['direction'] ?? 'asc'));

        if (! is_string($field) || trim($field) === '') {
            return $rows;
        }

        usort($rows, static function (array $a, array $b) use ($field, $direction): int {
            $left = $a[$field] ?? null;
            $right = $b[$field] ?? null;

            $cmp = (is_numeric($left) && is_numeric($right))
                ? ($left <=> $right)
                : strcmp((string) $left, (string) $right);

            return $direction === 'desc' ? -$cmp : $cmp;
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
