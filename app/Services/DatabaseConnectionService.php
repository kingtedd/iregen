<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;

class DatabaseConnectionService
{
    /**
     * Test a database connection using provided config.
     * Returns ['ok' => bool, 'message' => string, 'latency_ms' => int|null]
     */
    public function test(array $config): array
    {
        $driver = $config['driver'] ?? null;

        if (! in_array($driver, ['mysql', 'pgsql', 'sqlsrv', 'sqlite'])) {
            return ['ok' => false, 'message' => "Unsupported driver: {$driver}", 'latency_ms' => null];
        }

        $start = microtime(true);

        try {
            $dsn = $this->buildDsn($config);
            $pdo = new PDO(
                $dsn,
                $config['username'] ?? null,
                $config['password'] ?? null,
                [PDO::ATTR_TIMEOUT => 5, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
            );
            $pdo->query('SELECT 1');

            $latency = (int) round((microtime(true) - $start) * 1000);

            return ['ok' => true, 'message' => 'Connection successful.', 'latency_ms' => $latency];
        } catch (PDOException $e) {
            return ['ok' => false, 'message' => $e->getMessage(), 'latency_ms' => null];
        }
    }

    /**
     * Execute a safe read-only query (SELECT only) and return results.
     */
    public function query(array $config, string $sql): array
    {
        $sql = trim($sql);

        // Only allow SELECT statements
        if (! preg_match('/^SELECT\s/i', $sql)) {
            throw new \InvalidArgumentException('Only SELECT queries are allowed.');
        }

        // Block dangerous keywords
        $blocked = ['DROP', 'DELETE', 'TRUNCATE', 'UPDATE', 'INSERT', 'ALTER', 'CREATE', 'REPLACE', 'EXEC', 'EXECUTE'];
        foreach ($blocked as $keyword) {
            if (preg_match('/\b' . $keyword . '\b/i', $sql)) {
                throw new \InvalidArgumentException("Query contains disallowed keyword: {$keyword}");
            }
        }

        $driver = $config['driver'] ?? 'mysql';
        $connName = 'ds_runtime_' . md5(json_encode($config));

        // Register a temporary runtime connection
        config(["database.connections.{$connName}" => array_merge([
            'driver'   => $driver,
            'charset'  => 'utf8',
            'prefix'   => '',
        ], $config)]);

        try {
            $results = DB::connection($connName)->select($sql);
            return [
                'rows'    => array_map(fn($r) => (array) $r, $results),
                'count'   => count($results),
            ];
        } finally {
            // Clean up temp connection from config
            DB::purge($connName);
        }
    }

    private function buildDsn(array $config): string
    {
        return match ($config['driver']) {
            'mysql'  => sprintf('mysql:host=%s;port=%s;dbname=%s',
                $config['host'] ?? '127.0.0.1',
                $config['port'] ?? 3306,
                $config['database'] ?? ''
            ),
            'pgsql'  => sprintf('pgsql:host=%s;port=%s;dbname=%s',
                $config['host'] ?? '127.0.0.1',
                $config['port'] ?? 5432,
                $config['database'] ?? ''
            ),
            'sqlsrv' => sprintf('sqlsrv:Server=%s,%s;Database=%s',
                $config['host'] ?? 'localhost',
                $config['port'] ?? 1433,
                $config['database'] ?? ''
            ),
            'sqlite' => 'sqlite:' . ($config['database'] ?? ':memory:'),
            default  => throw new \InvalidArgumentException('Unsupported driver'),
        };
    }
}
