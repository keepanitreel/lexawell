<?php

namespace App\Services\Tools;

use App\Contracts\ToolInterface;
use App\Models\DataSource;

class SqlQueryTool implements ToolInterface
{
    /**
     * SQL keywords that indicate a write operation.
     *
     * @var list<string>
     */
    private const BLOCKED_KEYWORDS = [
        'INSERT',
        'UPDATE',
        'DELETE',
        'DROP',
        'ALTER',
        'CREATE',
        'TRUNCATE',
        'REPLACE',
        'MERGE',
        'GRANT',
        'REVOKE',
        'CALL',
        'EXEC',
        'EXECUTE',
    ];

    public function name(): string
    {
        return 'SQL Query';
    }

    public function slug(): string
    {
        return 'sql_query';
    }

    public function description(): string
    {
        return 'Executes read-only SQL queries against a connected database data source.';
    }

    /**
     * @return array<string, mixed>
     */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => ['type' => 'string', 'description' => 'The SELECT SQL query to execute'],
                'data_source_id' => ['type' => 'integer', 'description' => 'The database data source ID'],
            ],
            'required' => ['query', 'data_source_id'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'columns' => ['type' => 'array', 'items' => ['type' => 'string']],
                'rows' => ['type' => 'array', 'items' => ['type' => 'object']],
                'row_count' => ['type' => 'integer'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(array $input, ?DataSource $dataSource = null): ToolResult
    {
        $query = trim($input['query'] ?? '');

        if (empty($query)) {
            return ToolResult::error('SQL query is required.');
        }

        if (! $this->isReadOnly($query)) {
            return ToolResult::error('Only SELECT queries are allowed. Write operations are blocked for security.');
        }

        if (! $dataSource || $dataSource->type !== 'database') {
            return ToolResult::error('A valid database data source is required.');
        }

        $config = $dataSource->configuration;

        if (empty($config)) {
            return ToolResult::error('Data source has no database configuration.');
        }

        try {
            $connectionName = 'dynamic_'.$dataSource->id;

            config(["database.connections.{$connectionName}" => [
                'driver' => $config['driver'] ?? 'mysql',
                'host' => $config['host'] ?? '127.0.0.1',
                'port' => $config['port'] ?? '3306',
                'database' => $config['database'] ?? '',
                'username' => $config['username'] ?? '',
                'password' => $config['password'] ?? '',
            ]]);

            $results = \Illuminate\Support\Facades\DB::connection($connectionName)
                ->select(\Illuminate\Support\Facades\DB::raw($query)->getValue(
                    \Illuminate\Support\Facades\DB::connection($connectionName)->getQueryGrammar()
                ));

            // Limit to 100 rows
            $results = array_slice($results, 0, 100);
            $rows = array_map(fn ($row) => (array) $row, $results);
            $columns = ! empty($rows) ? array_keys($rows[0]) : [];

            return ToolResult::success(
                'Query returned '.count($rows).' row(s).',
                ['columns' => $columns, 'rows' => $rows, 'row_count' => count($rows)],
                'table',
            );
        } catch (\Throwable $e) {
            return ToolResult::error("Query failed: {$e->getMessage()}");
        } finally {
            // Clean up the dynamic connection
            \Illuminate\Support\Facades\DB::purge($connectionName ?? '');
        }
    }

    private function isReadOnly(string $query): bool
    {
        // Remove comments and normalize whitespace
        $cleaned = preg_replace('/--.*$/m', '', $query);
        $cleaned = preg_replace('/\/\*.*?\*\//s', '', $cleaned);
        $cleaned = trim($cleaned);

        // Block multi-statement queries (semicolons)
        if (str_contains($cleaned, ';')) {
            $afterSemicolon = trim(substr($cleaned, strpos($cleaned, ';') + 1));
            if ($afterSemicolon !== '') {
                return false;
            }
        }

        // Check if query starts with SELECT, SHOW, DESCRIBE, or EXPLAIN
        if (! preg_match('/^\s*(SELECT|SHOW|DESCRIBE|EXPLAIN)\b/i', $cleaned)) {
            return false;
        }

        // Check for blocked keywords that could indicate injection
        foreach (self::BLOCKED_KEYWORDS as $keyword) {
            if (preg_match('/\b'.$keyword.'\b/i', $cleaned)) {
                return false;
            }
        }

        return true;
    }
}
