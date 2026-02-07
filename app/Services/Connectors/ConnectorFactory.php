<?php

namespace App\Services\Connectors;

use App\Models\DataSource;

class ConnectorFactory
{
    /**
     * @var array<string, class-string<DataSourceConnector>>
     */
    private static array $typeMap = [
        'database' => DatabaseConnector::class,
        's3' => S3Connector::class,
        'google_drive' => GoogleDriveConnector::class,
    ];

    /**
     * Resolve a connector instance for the given data source.
     */
    public static function make(DataSource $dataSource): DataSourceConnector
    {
        $class = self::$typeMap[$dataSource->type] ?? null;

        if ($class === null) {
            throw new \InvalidArgumentException("No connector available for data source type: {$dataSource->type}");
        }

        return new $class;
    }
}
