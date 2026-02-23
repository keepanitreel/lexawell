<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateContextRequest;
use App\Models\ApiCredential;
use App\Models\DataSource;
use App\Services\Connectors\ConnectorFactory;
use App\Services\LlmProviders\LlmProviderFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataSourceContextController extends Controller
{
    public function __invoke(GenerateContextRequest $request): StreamedResponse
    {
        $team = $request->user()->currentTeam();

        $credential = ApiCredential::withoutGlobalScopes()
            ->where('team_id', $team->id)
            ->where('is_default', true)
            ->first();

        if (! $credential) {
            abort(422, 'No default API credential configured. Please add one in Settings.');
        }

        $schemaInfo = $this->resolveSchemaInfo($request);
        $systemPrompt = $this->buildSystemPrompt($request->validated('type'), $schemaInfo, $request->validated('current_context'));
        $messages = $this->buildMessages($systemPrompt, $request->validated('messages'));

        $provider = LlmProviderFactory::make($credential);

        return new StreamedResponse(function () use ($provider, $messages) {
            try {
                foreach ($provider->stream($messages) as $chunk) {
                    if ($chunk->contentDelta) {
                        echo 'data: '.json_encode(['type' => 'content_delta', 'content' => $chunk->contentDelta])."\n\n";

                        if (ob_get_level() > 0) {
                            ob_flush();
                        }

                        flush();
                    }
                }

                echo 'data: '.json_encode(['type' => 'done'])."\n\n";

                if (ob_get_level() > 0) {
                    ob_flush();
                }

                flush();
            } catch (\Throwable $e) {
                echo 'data: '.json_encode(['type' => 'error', 'message' => $e->getMessage()])."\n\n";

                if (ob_get_level() > 0) {
                    ob_flush();
                }

                flush();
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
                return $this->formatSchema($dataSource->schema_cache);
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
     * @return list<array{role: string, content: string}>
     */
    private function buildMessages(string $systemPrompt, array $userMessages): array
    {
        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        foreach ($userMessages as $msg) {
            $messages[] = ['role' => $msg['role'], 'content' => $msg['content']];
        }

        return $messages;
    }
}
