<?php

namespace App\Services\Connectors;

use App\Models\DataSource;

interface DataSourceConnector
{
    /**
     * Test if the connection to the data source is valid.
     */
    public function testConnection(DataSource $dataSource): bool;

    /**
     * Get metadata such as schema info, file lists, or table definitions.
     *
     * @return array<string, mixed>
     */
    public function getMetadata(DataSource $dataSource): array;

    /**
     * Fetch specific content from the data source by identifier.
     */
    public function fetchContent(DataSource $dataSource, string $identifier): string;
}
