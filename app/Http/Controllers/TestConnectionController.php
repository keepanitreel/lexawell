<?php

namespace App\Http\Controllers;

use App\Http\Requests\TestConnectionRequest;
use App\Models\DataSource;
use App\Services\Connectors\ConnectorFactory;
use Illuminate\Http\JsonResponse;

class TestConnectionController extends Controller
{
    public function __invoke(TestConnectionRequest $request): JsonResponse
    {
        $dataSource = new DataSource([
            'type' => $request->validated('type'),
            'configuration' => $request->validated('configuration'),
        ]);

        try {
            $connector = app(ConnectorFactory::class)->make($dataSource);
            $success = $connector->testConnection($dataSource);

            return response()->json([
                'success' => $success,
                'message' => $success
                    ? 'Connection successful.'
                    : 'Could not establish connection. Please check your credentials.',
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Connection failed: '.$e->getMessage(),
            ]);
        }
    }
}
