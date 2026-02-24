<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateContextRequest;
use App\Models\ApiCredential;
use App\Models\DataSource;
use App\Services\Connectors\ConnectorFactory;
use App\Services\LlmProviders\LlmProviderFactory;
use App\Services\LlmProviders\LlmStreamChunk;
use App\Services\Tools\SqlQueryTool;
use App\Services\Tools\ToolResult;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataSourceContextController extends Controller
{
    private const MAX_TOOL_ITERATIONS = 5;

    public function __invoke(GenerateContextRequest $request): StreamedResponse|JsonResponse
    {
        $team = $request->user()->currentTeam();

        $credential = ApiCredential::withoutGlobalScopes()
            ->where('team_id', $team->id)
            ->where('is_default', true)
            ->first();

        if (! $credential) {
            return response()->json([
                'message' => 'No default API credential configured. Please add one in Settings.',
            ], 422);
        }

        $schemaInfo = $this->resolveSchemaInfo($request);
        $systemPrompt = $this->buildSystemPrompt($request->validated('type'), $schemaInfo, $request->validated('current_context'));
        $messages = $this->buildMessages($systemPrompt, $request->validated('messages'));

        $provider = LlmProviderFactory::make($credential);
        $dataSource = $this->resolveDataSource($request);
        $tools = $this->getToolSchemas($request->validated('type'), $dataSource);

        return new StreamedResponse(function () use ($provider, $messages, $tools, $dataSource) {
            try {
                $iterations = 0;

                while ($iterations < self::MAX_TOOL_ITERATIONS) {
                    $fullContent = '';
                    $toolCalls = [];

                    foreach ($provider->stream($messages, $tools) as $chunk) {
                        /** @var LlmStreamChunk $chunk */
                        if ($chunk->contentDelta) {
                            $fullContent .= $chunk->contentDelta;
                            $this->sendEvent(['type' => 'content_delta', 'content' => $chunk->contentDelta]);
                        }

                        if ($chunk->toolCall) {
                            $this->accumulateToolCall($toolCalls, $chunk->toolCall);

                            if (! empty($chunk->toolCall['name'])) {
                                $this->sendEvent(['type' => 'tool_call', 'tool' => $chunk->toolCall['name']]);
                            }
                        }
                    }

                    if (! empty($toolCalls)) {
                        // Add assistant message with tool calls to history
                        $messages[] = ['role' => 'assistant', 'content' => $fullContent ?: null, 'tool_calls' => $toolCalls];

                        foreach ($toolCalls as $toolCall) {
                            $result = $this->executeToolCall($toolCall, $dataSource);
                            $this->sendEvent(['type' => 'tool_result', 'tool' => $toolCall['name'] ?? '', 'result' => $result->content]);

                            // Add tool result to message history for next iteration
                            $messages[] = [
                                'role' => 'tool',
                                'tool_call_id' => $toolCall['id'] ?? '',
                                'content' => $result->content,
                            ];
                        }

                        $iterations++;

                        continue;
                    }

                    // No tool calls — done
                    $this->sendEvent(['type' => 'done']);

                    return;
                }

                $this->sendEvent(['type' => 'done']);
            } catch (\Throwable $e) {
                $this->sendEvent(['type' => 'error', 'message' => $e->getMessage()]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function resolveSchemaInfo(GenerateContextRequest $request): ?string
    {
        $type = $request->validated('type');

        // For existing data sources (edit flow), use cached schema
        if ($request->validated('data_source_id')) {
            $dataSource = DataSource::find($request->validated('data_source_id'));
            if ($dataSource && ! empty($dataSource->schema_cache['tables'])) {
                $schema = $dataSource->schema_cache;

                // Filter to only allowed tables
                if (! empty($dataSource->allowed_tables)) {
                    $schema['tables'] = array_intersect_key(
                        $schema['tables'],
                        array_flip($dataSource->allowed_tables),
                    );
                }

                return $this->formatSchema($schema);
            }

            return null;
        }

        // For new data sources (create flow), try to introspect live
        if ($type === 'database' && $request->validated('configuration')) {
            try {
                $tempSource = new DataSource([
                    'type' => 'database',
                    'configuration' => $request->validated('configuration'),
                ]);

                $connector = app(ConnectorFactory::class)->make($tempSource);
                $metadata = $connector->getMetadata($tempSource);

                return $this->formatSchema($metadata);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * @param  array{tables: array<string, array{columns: list<array{name: string, type: string, nullable: bool}>}>}  $schema
     */
    private function formatSchema(array $schema): string
    {
        $lines = [];

        foreach ($schema['tables'] ?? [] as $tableName => $tableInfo) {
            $lines[] = "Table: {$tableName}";
            foreach ($tableInfo['columns'] ?? [] as $column) {
                $nullable = $column['nullable'] ? 'nullable' : 'not null';
                $lines[] = "  - {$column['name']} ({$column['type']}, {$nullable})";
            }
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    private function buildSystemPrompt(string $type, ?string $schemaInfo, ?string $currentContext): string
    {
        $prompt = <<<'PROMPT'
You are an AI assistant helping a user describe their data source so that other AI agents can understand it better.

Your goal is to help them write a clear, concise description that covers:
- What the data represents (domain, purpose)
- Key tables/files and what they contain
- Important relationships between entities
- Domain-specific terminology or abbreviations
- Any quirks or conventions in the data

Guidelines:
- Be conversational and helpful
- Ask clarifying questions if the schema alone isn't enough to understand the domain
- You have access to a sql_query tool — use it to explore the actual data (e.g. sample rows, distinct values, row counts) to better understand the data source
- When you have enough information, provide a suggested context prompt wrapped in triple backticks with the label "context", like:

```context
Your suggested prompt text here...
```

The user can then apply this suggestion directly.
PROMPT;

        if ($schemaInfo) {
            $prompt .= "\n\nHere is the database schema:\n\n{$schemaInfo}";
        } elseif ($type === 's3') {
            $prompt .= "\n\nThis is an S3 storage bucket. Ask the user about what files it contains and how they're organized.";
        } elseif ($type === 'file_upload') {
            $prompt .= "\n\nThis is a file upload data source. Ask the user about what documents they've uploaded and what they contain.";
        }

        if ($currentContext) {
            $prompt .= "\n\nThe user has already written this context (they may want to improve it):\n\n{$currentContext}";
        }

        return $prompt;
    }

    /**
     * @param  list<array{role: string, content: string}>  $userMessages
     * @return list<array<string, mixed>>
     */
    private function buildMessages(string $systemPrompt, array $userMessages): array
    {
        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        foreach ($userMessages as $msg) {
            $messages[] = ['role' => $msg['role'], 'content' => $msg['content']];
        }

        return $messages;
    }

    private function resolveDataSource(GenerateContextRequest $request): ?DataSource
    {
        if ($request->validated('data_source_id')) {
            return DataSource::find($request->validated('data_source_id'));
        }

        if ($request->validated('type') === 'database' && $request->validated('configuration')) {
            $dataSource = new DataSource([
                'type' => 'database',
                'configuration' => $request->validated('configuration'),
            ]);

            // Set a fake ID so SqlQueryTool can create a dynamic connection name
            $dataSource->id = 0;

            return $dataSource;
        }

        return null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getToolSchemas(string $type, ?DataSource $dataSource): array
    {
        if ($type !== 'database' || ! $dataSource) {
            return [];
        }

        $tool = app(SqlQueryTool::class);

        return [[
            'slug' => $tool->slug(),
            'description' => $tool->description(),
            'input_schema' => $tool->inputSchema(),
        ]];
    }

    /**
     * @param  array<string, mixed>  $toolCall
     */
    private function executeToolCall(array $toolCall, ?DataSource $dataSource): ToolResult
    {
        $toolSlug = $toolCall['name'] ?? '';

        if ($toolSlug !== 'sql_query') {
            return ToolResult::error("Unknown tool: {$toolSlug}");
        }

        $arguments = $toolCall['arguments'] ?? [];
        if (is_string($arguments)) {
            $arguments = json_decode($arguments, true) ?? [];
        }

        if (! $dataSource) {
            return ToolResult::error('No data source available for tool execution.');
        }

        return app(SqlQueryTool::class)->execute($arguments, $dataSource);
    }

    /**
     * @param  list<array<string, mixed>>  $toolCalls
     * @param  array<string, mixed>  $chunk
     */
    private function accumulateToolCall(array &$toolCalls, array $chunk): void
    {
        if (isset($chunk['id']) && $chunk['id']) {
            $toolCalls[] = [
                'id' => $chunk['id'],
                'name' => $chunk['name'] ?? '',
                'arguments' => '',
            ];
        } elseif (isset($chunk['arguments']) && ! empty($toolCalls)) {
            $lastIndex = count($toolCalls) - 1;
            $existing = $toolCalls[$lastIndex]['arguments'] ?? '';

            if (is_string($existing)) {
                $toolCalls[$lastIndex]['arguments'] = $existing.$chunk['arguments'];
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function sendEvent(array $data): void
    {
        echo 'data: '.json_encode($data)."\n\n";

        if (ob_get_level() > 0) {
            ob_flush();
        }

        flush();
    }
}
