<?php

namespace App\Services\Chat;

use App\Contracts\LlmProvider;
use App\Contracts\ToolInterface;
use App\Models\ApiCredential;
use App\Models\Conversation;
use App\Models\DataSource;
use App\Models\Message;
use App\Models\TeamUsage;
use App\Services\Billing\PlanLimitService;
use App\Services\LlmProviders\LlmProviderFactory;
use App\Services\LlmProviders\LlmResponse;
use App\Services\LlmProviders\LlmStreamChunk;
use App\Services\Memory\AgentMemoryService;
use App\Services\Tools\SaveMemoryTool;
use App\Services\Tools\ToolRegistry;
use Generator;

class ChatOrchestrator
{
    private const MAX_TOOL_ITERATIONS = 10;

    public function __construct(
        private ToolRegistry $toolRegistry,
        private PlanLimitService $planLimitService,
        private AgentMemoryService $memoryService,
    ) {}

    public function handleMessage(Conversation $conversation, string $userMessage): Message
    {
        $team = $conversation->team;
        $this->planLimitService->enforce($team, 'send_message');

        $userMsg = $this->storeMessage($conversation, 'user', $userMessage);
        $this->setInitialTitleIfNeeded($conversation, $userMessage);

        TeamUsage::currentForTeam($team)->incrementMetric('messages_sent');

        $agent = $conversation->agent;
        $provider = $this->resolveProvider($conversation);
        $tools = $this->getToolSchemas($agent);
        $systemPrompt = $this->buildSystemPrompt($conversation, $userMessage);

        $iterations = 0;

        while ($iterations < self::MAX_TOOL_ITERATIONS) {
            $messages = $this->buildMessageHistory($conversation, $systemPrompt);
            $response = $provider->chat($messages, $tools);

            if (! empty($response->toolCalls)) {
                $this->storeAssistantToolCalls($conversation, $agent->id, $response);
                $this->executeToolCalls($conversation, $response);
                $iterations++;

                continue;
            }

            $assistantMsg = $this->storeMessage(
                $conversation,
                'assistant',
                $response->content,
                $agent->id,
                $response->outputTokens,
            );

            $this->updateTokenCounts($conversation, $response);

            return $assistantMsg;
        }

        // Exceeded max iterations — store whatever content we have
        return $this->storeMessage(
            $conversation,
            'assistant',
            'I\'ve reached the maximum number of tool calls. Here\'s what I found so far based on the tools I used.',
            $agent->id,
        );
    }

    /**
     * @return Generator<int, array<string, mixed>>
     */
    public function handleStreamingMessage(Conversation $conversation, string $userMessage): Generator
    {
        $team = $conversation->team;
        $this->planLimitService->enforce($team, 'send_message');

        $this->storeMessage($conversation, 'user', $userMessage);
        $this->setInitialTitleIfNeeded($conversation, $userMessage);

        TeamUsage::currentForTeam($team)->incrementMetric('messages_sent');

        $agent = $conversation->agent;
        $provider = $this->resolveProvider($conversation);
        $tools = $this->getToolSchemas($agent);
        $systemPrompt = $this->buildSystemPrompt($conversation, $userMessage);

        $iterations = 0;

        while ($iterations < self::MAX_TOOL_ITERATIONS) {
            $messages = $this->buildMessageHistory($conversation, $systemPrompt);
            $fullContent = '';
            $toolCalls = [];
            $inputTokens = 0;
            $outputTokens = 0;

            foreach ($provider->stream($messages, $tools) as $chunk) {
                /** @var LlmStreamChunk $chunk */
                if ($chunk->contentDelta) {
                    $fullContent .= $chunk->contentDelta;
                    yield ['type' => 'content_delta', 'content' => $chunk->contentDelta];
                }

                if ($chunk->toolCall) {
                    $this->accumulateToolCall($toolCalls, $chunk->toolCall);

                    if (! empty($chunk->toolCall['name'])) {
                        yield ['type' => 'tool_call', 'tool' => $chunk->toolCall['name']];
                    }
                }

                if ($chunk->inputTokens) {
                    $inputTokens = $chunk->inputTokens;
                }

                if ($chunk->outputTokens) {
                    $outputTokens = $chunk->outputTokens;
                }
            }

            if (! empty($toolCalls)) {
                $this->storeAssistantToolCallsRaw($conversation, $agent->id, $fullContent, $toolCalls);

                foreach ($toolCalls as $toolCall) {
                    $result = $this->executeSingleToolCall($conversation, $toolCall);
                    yield ['type' => 'tool_result', 'result' => $result->content, 'tool' => $toolCall['name'] ?? ''];
                }

                $iterations++;

                continue;
            }

            $this->storeMessage($conversation, 'assistant', $fullContent, $agent->id, $outputTokens);

            $conversation->increment('total_input_tokens', $inputTokens);
            $conversation->increment('total_output_tokens', $outputTokens);

            $newTitle = $this->generateSmartTitle($conversation, $userMessage, $fullContent);
            if ($newTitle) {
                yield ['type' => 'title_updated', 'title' => $newTitle];
            }

            yield ['type' => 'message_complete', 'content' => ''];

            return;
        }

        yield ['type' => 'message_complete', 'content' => 'Maximum tool iterations reached.'];
    }

    private function generateSmartTitle(Conversation $conversation, string $userMessage, string $assistantResponse): ?string
    {
        // Only generate for the first exchange
        $messageCount = $conversation->messages()->count();
        if ($messageCount > 5) {
            return null;
        }

        try {
            $provider = $this->resolveProvider($conversation);
            $response = $provider->chat([
                ['role' => 'system', 'content' => 'Generate a concise 3-8 word title for this conversation. Return ONLY the title text, nothing else. No quotes.'],
                ['role' => 'user', 'content' => "User asked: {$userMessage}\n\nAssistant replied: ".mb_substr($assistantResponse, 0, 500)],
            ]);

            $title = trim($response->content);
            if ($title && mb_strlen($title) <= 100) {
                $conversation->update(['title' => $title]);

                return $title;
            }
        } catch (\Throwable) {
            // Title generation is non-critical; keep the truncated message title
        }

        return null;
    }

    private function setInitialTitleIfNeeded(Conversation $conversation, string $userMessage): void
    {
        if ($conversation->title !== null) {
            return;
        }

        $title = mb_strlen($userMessage) > 80
            ? mb_substr($userMessage, 0, 80).'...'
            : $userMessage;

        $conversation->update(['title' => $title]);
    }

    private function storeMessage(
        Conversation $conversation,
        string $role,
        ?string $content,
        ?int $agentId = null,
        int $tokenCount = 0,
        ?array $metadata = null,
    ): Message {
        return $conversation->messages()->create([
            'role' => $role,
            'content' => $content,
            'agent_id' => $agentId,
            'token_count' => $tokenCount,
            'metadata' => $metadata,
        ]);
    }

    private function resolveProvider(Conversation $conversation): LlmProvider
    {
        $credential = ApiCredential::withoutGlobalScopes()
            ->where('team_id', $conversation->team_id)
            ->where('is_default', true)
            ->first();

        if (! $credential) {
            throw new \RuntimeException('No default API credential found for this team.');
        }

        return LlmProviderFactory::make($credential);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getToolSchemas($agent): array
    {
        $tools = $this->toolRegistry->forAgent($agent);

        return $tools->map(fn (ToolInterface $tool) => [
            'slug' => $tool->slug(),
            'description' => $tool->description(),
            'input_schema' => $tool->inputSchema(),
        ])->all();
    }

    private function buildSystemPrompt(Conversation $conversation, ?string $userMessage = null): string
    {
        $agent = $conversation->agent;
        $prompt = $agent->assembleSystemPrompt();

        $dataSources = $agent->dataSources()
            ->withoutGlobalScopes()
            ->where('data_sources.status', 'ready')
            ->get(['data_sources.id', 'data_sources.name', 'data_sources.type', 'data_sources.description', 'data_sources.ai_context', 'data_sources.schema_cache']);

        if ($dataSources->isNotEmpty()) {
            $catalog = $dataSources->map(fn ($ds) => "- [{$ds->type}] {$ds->name} (ID: {$ds->id}): {$ds->description}")->join("\n");
            $prompt .= "\n\nAvailable data sources:\n{$catalog}";

            if ($dataSources->count() > 1) {
                $prompt .= "\n\nIMPORTANT: Each data source is a separate database connection. You cannot JOIN or query across data sources in a single SQL statement. To compare data between sources, run separate queries on each (using the correct data_source_id) and then compare the results in your reasoning.";
            }

            foreach ($dataSources as $ds) {
                $schemaSection = $this->formatSchemaForPrompt($ds);
                if ($schemaSection) {
                    $prompt .= "\n\n{$schemaSection}";
                }
            }
        }

        // Recall relevant memories
        if ($userMessage) {
            try {
                $memories = $this->memoryService->recall(
                    $conversation->team_id,
                    $agent->id,
                    $userMessage,
                );
                $memorySection = $this->memoryService->formatForPrompt($memories);
                if ($memorySection) {
                    $prompt .= "\n\n{$memorySection}";
                }
            } catch (\Throwable) {
                // Memory recall is non-critical
            }
        }

        // Add memory instruction if agent has the save_memory tool
        $hasMemoryTool = $agent->tools()
            ->withoutGlobalScopes()
            ->where('slug', 'save_memory')
            ->exists();

        if ($hasMemoryTool) {
            $prompt .= "\n\n## Memory\nWhen you discover important facts, statistics, user preferences, or insights about the data, use the save_memory tool to remember them for future conversations. Save specific, factual observations — not conversation details or questions asked.";
        }

        return $prompt;
    }

    private function formatSchemaForPrompt(DataSource $dataSource): ?string
    {
        if ($dataSource->type !== 'database') {
            return null;
        }

        $parts = [];

        if (! empty($dataSource->schema_cache['tables'])) {
            $schemaLines = ["Schema for \"{$dataSource->name}\" (ID: {$dataSource->id}):"];

            foreach ($dataSource->schema_cache['tables'] as $tableName => $tableInfo) {
                $schemaLines[] = "  Table: {$tableName}";
                foreach ($tableInfo['columns'] ?? [] as $column) {
                    $nullable = $column['nullable'] ? 'nullable' : 'not null';
                    $schemaLines[] = "    - {$column['name']} ({$column['type']}, {$nullable})";
                }
            }

            $parts[] = implode("\n", $schemaLines);
        }

        if ($dataSource->ai_context) {
            $parts[] = "Context provided by the data owner:\n{$dataSource->ai_context}";
        }

        return ! empty($parts) ? implode("\n\n", $parts) : null;
    }

    /**
     * @return list<array{role: string, content: string}>
     */
    private function buildMessageHistory(Conversation $conversation, string $systemPrompt): array
    {
        $messages = [['role' => 'system', 'content' => $systemPrompt]];

        $history = $conversation->messages()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        foreach ($history as $msg) {
            $entry = ['role' => $msg->role, 'content' => $msg->content ?? ''];

            if ($msg->role === 'tool' && isset($msg->metadata['tool_call_id'])) {
                $entry['tool_call_id'] = $msg->metadata['tool_call_id'];
            }

            if ($msg->role === 'assistant' && isset($msg->metadata['tool_calls'])) {
                $entry['tool_calls'] = $msg->metadata['tool_calls'];
            }

            $messages[] = $entry;
        }

        return $messages;
    }

    private function storeAssistantToolCalls(Conversation $conversation, int $agentId, LlmResponse $response): void
    {
        $toolCalls = array_map(fn (array $tc) => [
            'id' => $tc['id'],
            'type' => 'function',
            'function' => [
                'name' => $tc['name'],
                'arguments' => json_encode($tc['arguments']),
            ],
        ], $response->toolCalls);

        $this->storeMessage(
            $conversation,
            'assistant',
            $response->content ?: null,
            $agentId,
            $response->outputTokens,
            ['tool_calls' => $toolCalls],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $toolCalls
     */
    private function storeAssistantToolCallsRaw(Conversation $conversation, int $agentId, string $content, array $toolCalls): void
    {
        $formatted = array_map(function (array $tc) {
            $arguments = $tc['arguments'] ?? [];

            // Arguments from streaming are already a JSON string; don't double-encode
            if (is_string($arguments)) {
                $decoded = json_decode($arguments, true);
                $argumentsJson = $decoded !== null ? $arguments : json_encode([]);
            } else {
                $argumentsJson = json_encode($arguments);
            }

            return [
                'id' => $tc['id'] ?? '',
                'type' => 'function',
                'function' => [
                    'name' => $tc['name'] ?? '',
                    'arguments' => $argumentsJson,
                ],
            ];
        }, $toolCalls);

        $this->storeMessage(
            $conversation,
            'assistant',
            $content ?: null,
            $agentId,
            metadata: ['tool_calls' => $formatted],
        );
    }

    private function executeToolCalls(Conversation $conversation, LlmResponse $response): void
    {
        foreach ($response->toolCalls as $toolCall) {
            $this->executeSingleToolCall($conversation, $toolCall);
        }
    }

    /**
     * @param  array<string, mixed>  $toolCall
     */
    private function executeSingleToolCall(Conversation $conversation, array $toolCall): \App\Services\Tools\ToolResult
    {
        $toolSlug = $toolCall['name'] ?? '';

        try {
            $tool = $this->toolRegistry->get($toolSlug);
        } catch (\InvalidArgumentException) {
            $result = \App\Services\Tools\ToolResult::error("Unknown tool: {$toolSlug}");
            $this->storeToolResult($conversation, $toolCall, $result);

            return $result;
        }

        $arguments = $toolCall['arguments'] ?? [];
        if (is_string($arguments)) {
            $arguments = json_decode($arguments, true) ?? [];
        }

        // Contextualize SaveMemoryTool with team/agent/conversation
        if ($tool instanceof SaveMemoryTool) {
            $tool = $tool->withContext(
                $conversation->team_id,
                $conversation->agent_id,
                $conversation->id,
            );
        }

        $dataSource = $this->resolveDataSourceForTool($conversation, $arguments);
        $result = $tool->execute($arguments, $dataSource);

        $this->storeToolResult($conversation, $toolCall, $result);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $toolCall
     */
    private function storeToolResult(Conversation $conversation, array $toolCall, \App\Services\Tools\ToolResult $result): void
    {
        $this->storeMessage(
            $conversation,
            'tool',
            $result->content,
            metadata: [
                'tool_call_id' => $toolCall['id'] ?? '',
                'tool_name' => $toolCall['name'] ?? '',
                'success' => $result->success,
                'data' => $result->data,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function resolveDataSourceForTool(Conversation $conversation, array $arguments): ?DataSource
    {
        $dataSourceId = $arguments['data_source_id'] ?? null;
        $agent = $conversation->agent;

        if ($dataSourceId && $agent) {
            return $agent->dataSources()
                ->withoutGlobalScopes()
                ->find($dataSourceId);
        }

        if ($agent) {
            return $agent->dataSources()
                ->withoutGlobalScopes()
                ->where('data_sources.status', 'ready')
                ->first();
        }

        // Fallback to team-level data sources if no agent
        return DataSource::withoutGlobalScopes()
            ->where('team_id', $conversation->team_id)
            ->where('status', 'ready')
            ->first();
    }

    private function updateTokenCounts(Conversation $conversation, LlmResponse $response): void
    {
        $conversation->increment('total_input_tokens', $response->inputTokens);
        $conversation->increment('total_output_tokens', $response->outputTokens);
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
}
