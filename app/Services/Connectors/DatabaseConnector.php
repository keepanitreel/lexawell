<?php

namespace App\Services\Connectors;

use App\Models\DataSource;
use PDO;
use PDOException;

class DatabaseConnector implements DataSourceConnector
{
    /**
     * Test if the database connection is valid.
     */
    public function testConnection(DataSource $dataSource): bool
    {
        try {
            $pdo = $this->createConnection($dataSource);
            $pdo->query('SELECT 1');

            return true;
        } catch (PDOException) {
            return false;
        }
    }

    /**
     * Get schema metadata including tables and their columns.
     *
     * @return array{tables: array<string, array{columns: list<array{name: string, type: string, nullable: bool, default: string|null}>}>}
     */
    public function getMetadata(DataSource $dataSource): array
    {
        $pdo = $this->createConnection($dataSource);

        /** @var array{driver: string, database: string} $config */
        $config = $dataSource->configuration;

        $schemaFilter = $config['driver'] === 'pgsql' ? 'public' : $config['database'];

        $statement = $pdo->prepare(
            'SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_DEFAULT
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = ?
            ORDER BY TABLE_NAME, ORDINAL_POSITION'
        );
        $statement->execute([$schemaFilter]);

        $tables = [];

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $tableName = $row['TABLE_NAME'];

            if (! isset($tables[$tableName])) {
                $tables[$tableName] = ['columns' => []];
            }

            $tables[$tableName]['columns'][] = [
                'name' => $row['COLUMN_NAME'],
                'type' => $row['DATA_TYPE'],
                'nullable' => $row['IS_NULLABLE'] === 'YES',
                'default' => $row['COLUMN_DEFAULT'],
            ];
        }

        return ['tables' => $tables];
    }

    /**
     * Database content is not fetched directly. SQL queries are executed
     * by the SQL tool at chat time instead.
     */
    public function fetchContent(DataSource $dataSource, string $identifier): string
    {
        return '';
    }

    /**
     * Create a read-only PDO connection from the data source configuration.
     *
     * @throws PDOException
     */
    private function createConnection(DataSource $dataSource): PDO
    {
        /** @var array{driver: string, host: string, port: int|string, database: string, username: string, password: string} $config */
        $config = $dataSource->configuration;

        $dsn = match ($config['driver']) {
            'mysql' => "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']}",
            'pgsql' => "pgsql:host={$config['host']};port={$config['port']};dbname={$config['database']}",
            default => throw new \InvalidArgumentException("Unsupported database driver: {$config['driver']}"),
        };

        $pdo = new PDO($dsn, $config['username'], $config['password'] ?? '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
            PDO::ATTR_CASE => PDO::CASE_UPPER,
        ]);

        match ($config['driver']) {
            'pgsql' => $pdo->exec('SET SESSION CHARACTERISTICS AS TRANSACTION READ ONLY'),
            'mysql' => $pdo->exec('SET SESSION TRANSACTION READ ONLY'),
            default => null,
        };

        return $pdo;
    }
}
