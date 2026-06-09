<?php

namespace App\Services;

use Config\Database;
use InvalidArgumentException;

class DatabaseConnectionService
{
    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    public function test(array $config): array
    {
        $driver = strtolower((string) ($config['driver'] ?? ''));
        if (! in_array($driver, ['mysql', 'pgsql', 'sqlsrv', 'sqlite'], true)) {
            return [
                'ok' => false,
                'message' => 'Unsupported driver: ' . $driver,
                'latency_ms' => null,
            ];
        }

        $start = microtime(true);

        try {
            $db = Database::connect($this->runtimeConfig($config), false);
            $query = $db->query('SELECT 1 AS health_check');
            $query->freeResult();
            $db->close();

            return [
                'ok' => true,
                'message' => 'Connection successful.',
                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
            ];
        } catch (\Throwable $exception) {
            return [
                'ok' => false,
                'message' => $exception->getMessage(),
                'latency_ms' => null,
            ];
        }
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function query(array $config, string $sql, array $params = []): array
    {
        $sql = trim($sql);

        if ($sql === '' || ! preg_match('/^SELECT\b/i', $sql)) {
            throw new InvalidArgumentException('Only SELECT queries are allowed.');
        }

        $blocked = ['DROP', 'DELETE', 'TRUNCATE', 'UPDATE', 'INSERT', 'ALTER', 'CREATE', 'REPLACE', 'EXEC', 'EXECUTE'];

        foreach ($blocked as $keyword) {
            if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/i', $sql)) {
                throw new InvalidArgumentException('Query contains disallowed keyword: ' . $keyword);
            }
        }

        // Replace named parameters (:param) with values
        if (! empty($params)) {
            foreach ($params as $key => $value) {
                $placeholder = ':' . ltrim($key, ':');
                $escapedValue = is_string($value) ? "'" . addslashes($value) . "'" : $value;
                $sql = str_replace($placeholder, (string) $escapedValue, $sql);
            }
        }

        $db = Database::connect($this->runtimeConfig($config), false);

        try {
            $result = $db->query($sql);
            $rows = $result->getResultArray();
            $result->freeResult();

            return [
                'rows' => $rows,
                'count' => count($rows),
                'columns' => $rows === [] ? [] : array_keys($rows[0]),
            ];
        } finally {
            $db->close();
        }
    }

    /**
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function runtimeConfig(array $config): array
    {
        $driver = strtolower((string) ($config['driver'] ?? 'mysql'));

        $driverMap = [
            'mysql' => 'MySQLi',
            'pgsql' => 'Postgre',
            'sqlsrv' => 'SQLSRV',
            'sqlite' => 'SQLite3',
        ];

        $dbConfig = [
            'DSN' => '',
            'hostname' => (string) ($config['host'] ?? '127.0.0.1'),
            'username' => (string) ($config['username'] ?? ''),
            'password' => (string) ($config['password'] ?? ''),
            'database' => (string) ($config['database'] ?? ''),
            'DBDriver' => $driverMap[$driver] ?? 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug' => false,
            'charset' => 'utf8mb4',
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre' => '',
            'encrypt' => false,
            'compress' => false,
            'strictOn' => false,
            'failover' => [],
            'port' => (int) ($config['port'] ?? ($driver === 'pgsql' ? 5432 : ($driver === 'sqlsrv' ? 1433 : 3306))),
            'numberNative' => false,
            'dateFormat' => [
                'date' => 'Y-m-d',
                'datetime' => 'Y-m-d H:i:s',
                'time' => 'H:i:s',
            ],
        ];

        if ($driver === 'sqlite') {
            $dbConfig['database'] = (string) ($config['database'] ?? ':memory:');
            $dbConfig['hostname'] = '';
            $dbConfig['port'] = 0;
            $dbConfig['charset'] = 'utf8';
            $dbConfig['DBCollat'] = 'utf8_general_ci';
        }

        return $dbConfig;
    }
}
