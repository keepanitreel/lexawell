<?php

namespace App\Http\Controllers;

use App\Models\DataSource;
use App\Services\Connectors\ConnectorFactory;
use Illuminate\Http\JsonResponse;

class DataSourceTableController extends Controller
{
    public function __invoke(DataSource $dataSource, ConnectorFactory $connectorFactory): JsonResponse
    {
        if ($dataSource->type !== 'database') {
            return response()->json(['tables' => []], 200);
        }

        try {
            $connector = $connectorFactory->make($dataSource);
            $metadata = $connector->getMetadata($dataSource);

            $dataSource->update([
                'schema_cache' => $metadata,
                'schema_cached_at' => now(),
            ]);

            $tables = array_keys($metadata['tables'] ?? []);
            sort($tables);

            return response()->json(['tables' => $tables]);
        } catch (\Throwable) {
            return response()->json(['tables' => [], 'error' => 'Could not connect to database.'], 200);
        }
    }
}
