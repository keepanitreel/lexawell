<?php

namespace App\Services\Chat;

use App\Contracts\LlmProvider;
use App\Contracts\ToolInterface;
use App\Models\Agent;
use App\Models\ApiCredential;
use App\Models\Conversation;
use App\Models\DataSource;
use App\Models\Message;
use App\Models\TaskGroup;
use App\Models\TeamUsage;
use App\Services\Billing\PlanLimitService;
use App\Services\LlmProviders\LlmProviderFactory;
use App\Services\LlmProviders\LlmResponse;
use App\Services\LlmProviders\LlmStreamChunk;
use App\Services\Tools\ToolRegistry;
use App\Services\Tools\ToolResult;
use Generator;

class TaskGroupOrchestrator
{
    private const MAX_SUB_AGENT_CALLS = 5;

    private const MAX_TOOL_ITERATIONS = 10;

    public function __construct(
        private ToolRegistry $toolRegistry,
        private PlanLimitService $planLimitService,
    ) {}

    /**
     * Handle a streaming message in a Task Group conversation.
     *
     * The orchestrator LLM receives the user message along with a catalog of
     * available agents and uses a special `delegate_to_agent` tool to dispatch
     * sub-tasks. Each sub-agent runs with its own system prompt and tools.
     * After all delegations complete, the orchestrator synthesizes a final response.
     *
     * @return Generator<int, array<string, mixed>>
     */
    public function handleStreamingMessage(Conversation $conversation, string $userMessage): Generator
    {
        $team = $conversation->team;
        $this->planLimitService->enforce($team, 'send_message');

        $this->storeMessage($conversation, 'user', $userMessage);
        TeamUsage::currentForTeam($team)->incrementMetric('messages_sent');

        $taskGroup = $conversation->taskGroup;
        if (! $taskGroup) {
            yield ['type' => 'error', 'content' => 'No task group found for this conversation.'];

            return;
        }

        $taskGroup->load('agents.tools');
        $provider = $this->resolveProvider($conversation);

        $orchestratorPrompt = $this->buildOrchestratorPrompt($taskGroup);
        $delegationTool = $this->buildDelegationTool($taskGroup);

        $messages = $this->buildMessageHistory($conversation, $orchestratorPrompt);
        $fullContent = '';
        $delegations = [];

        foreach ($provider->stream($messages, [$delegationTool]) as $chunk) {
            /** @var LlmStreamChunk $chunk */
            if ($chunk->contentDelta) {
                $fullContent .= $chunk->contentDelta;
                yield ['type' => 'content', 'content' => $chunk->contentDelta];
            }

            if ($chunk->toolCall) {
                $this->accumulateToolCall($delegations, $chunk->toolCall);
                yield ['type' => 'tool_call', 'metadata' => ['tool' => 'delegate_to_agent', 'status' => 'delegating']];
            }
        }

        if (empty($delegations)) {
            $this->storeMessage($conversation, 'assistant', $fullContent);
            yield ['type' => 'done', 'content' => ''];

            return;
        }

        $this->storeMessage($conversation, 'assistant', $fullContent ?: 'Delegating to agents...', metadata: [
            'tool_calls' => $this->formatToolCalls($delegations),
        ]);

        $delegationCount = 0;

        foreach ($delegations as $delegation) {
            if ($delegationCount >= self::MAX_SUB_AGENT_CALLS) {
                break;
            }

            $args = $this->parseDelegationArgs($delegation);
            $agentId = $args['agent_id'] ?? '';
            $task = $args['task'] ?? '';

            $agent = $taskGroup->agents->firstWhere('id', (int) $agentId);
            if (! $agent) {
                $this->storeMessage($conversation, 'tool', "Agent with ID '{$agentId}' not found.", metadata: [
                    'tool_call_id' => $delegation['id'] ?? '',
                    'tool_name' => 'delegate_to_agent',
                    'success' => false,
                ]);

                continue;
            }

            yield ['type' => 'tool_call', 'metadata' => ['tool' => 'delegate_to_agent', 'agent' => $agent->name, 'status' => 'running']];

            $subResult = $this->runSubAgent($conversation, $agent, $task, $provider);

            $this->storeMessage($conversation, 'tool', $subResult, metadata: [
                'tool_call_id' => $delegation['id'] ?? '',
                'tool_name' => 'delegate_to_agent',
                'agent_id' => $agent->id,
                'agent_name' => $agent->name,
                'success' => true,
            ]);

            $delegationCount++;

            yield ['type' => 'tool_result', 'content' => $subResult, 'metadata' => ['agent' => $agent->name]];
        }

        yield ['type' => 'tool_call', 'metadata' => ['tool' => 'synthesize', 'status' => 'running']];

        $synthesisMessages = $this->buildMessageHistory($conversation, $orchestratorPrompt);
        $synthesis = '';

        foreach ($provider->stream($synthesisMessages, []) as $chunk) {
            /** @var LlmStreamChunk $chunk */
            if ($chunk->contentDelta) {
                $synthesis .= $chunk->contentDelta;
                yield ['type' => 'content', 'content' => $chunk->contentDelta];
            }
        }

        $this->storeMessage($conversation, 'assistant', $synthesis);
        yield ['type' => 'done', 'content' => ''];
    }

    /**
     * Handle a non-streaming message in a Task Group conversation.
     */
    public function handleMessage(Conversation $conversation, string $userMessage): Message
    {
        $team = $conversation->team;
        $this->planLimitService->enforce($team, 'send_message');

        $this->storeMessage($conversation, 'user', $userMessage);
        TeamUsage::currentForTeam($team)->incrementMetric('messages_sent');

        $taskGroup = $conversation->taskGroup;
        if (! $taskGroup) {
            return $this->storeMessage($conversation, 'assistant', 'No task group found for this conversation.');
        }

        $taskGroup->load('agents.tools');
        $provider = $this->resolveProvider($conversation);

        $orchestratorPrompt = $this->buildOrchestratorPrompt($taskGroup);
        $delegationTool = $this->buildDelegationTool($taskGroup);

        $messages = $this->buildMessageHistory($conversation, $orchestratorPrompt);
        $response = $provider->chat($messages, [$delegationTool]);

        if (empty($response->toolCalls)) {
            return $this->storeMessage($conversation, 'assistant', $response->content);
        }

        $this->storeMessage($conversation, 'assistant', $response->content ?: 'Delegating to agents...', metadata: [
            'tool_calls' => $this->formatToolCallsFromResponse($response),
        ]);

        $delegationCount = 0;

        foreach ($response->toolCalls as $toolCall) {
            if ($delegationCount >= self::MAX_SUB_AGENT_CALLS) {
                break;
            }

            $args = $toolCall['arguments'] ?? [];
            $agentId = $args['agent_id'] ?? '';
            $task = $args['task'] ?? '';

            $agent = $taskGroup->agents->firstWhere('id', (int) $agentId);
            if (! $agent) {
                $this->storeMessage($conversation, 'tool', "Agent with ID '{$agentId}' not found.", metadata: [
                    'tool_call_id' => $toolCall['id'] ?? '',
                    'tool_name' => 'delegate_to_agent',
                    'success' => false,
                ]);

                continue;
            }

            $subResult = $this->runSubAgent($conversation, $agent, $task, $provider);
            $this->storeMessage($conversation, 'tool', $subResult, metadata: [
                'tool_call_id' => $toolCall['id'] ?? '',
                'tool_name' => 'delegate_to_agent',
                'agent_id' => $agent->id,
                'agent_name' => $agent->name,
                'success' => true,
            ]);

            $delegationCount++;
        }

        $synthesisMessages = $this->buildMessageHistory($conversation, $orchestratorPrompt);
        $finalResponse = $provider->chat($synthesisMessages, []);

        return $this->storeMessage($conversation, 'assistant', $finalResponse->content);
    }

    /**
     * Build the orchestrator system prompt including the agent catalog.
     */
    private function buildOrchestratorPrompt(TaskGroup $taskGroup): string
    {
        $prompt = $taskGroup->orchestrator_prompt;
        $prompt .= "\n\n## Available Agents\n";

        foreach ($taskGroup->agents as $agent) {
            $roleDesc = $agent->pivot->role_description ?? $agent->description;
            $toolNames = $agent->tools->pluck('name')->join(', ');
            $prompt .= "\n### {$agent->name} (ID: {$agent->id})\n";
            $prompt .= "Role: {$roleDesc}\n";
            if ($toolNames) {
                $prompt .= "Tools: {$toolNames}\n";
            }
        }

        $prompt .= "\nUse the `delegate_to_agent` tool to delegate specific tasks to agents. You can delegate to multiple agents. After receiving their results, synthesize a comprehensive response.";

        return $prompt;
    }

    /**
     * Build the delegation tool schema with valid agent IDs as an enum.
     *
     * @return array<string, mixed>
     */
    private function buildDelegationTool(TaskGroup $taskGroup): array
    {
        $agentIds = $taskGroup->agents->pluck('id')->map(fn ($id) => (string) $id)->toArray();

        return [
            'slug' => 'delegate_to_agent',
            'description' => 'Delegate a task to a specific agent. The agent will process the task using its own tools and return the result.',
            'input_schema' => [
                'type' => 'object',
                'properties' => [
                    'agent_id' => [
                        'type' => 'string',
                        'description' => 'The ID of the agent to delegate to.',
                        'enum' => $agentIds,
                    ],
                    'task' => [
                        'type' => 'string',
                        'description' => 'The specific task or question for the agent to handle.',
                    ],
                ],
                'required' => ['agent_id', 'task'],
            ],
        ];
    }

    /**
     * Run a sub-agent with its own system prompt and tools, returning
     * the final text result. Tool calls within the sub-agent are executed
     * in a loop up to MAX_TOOL_ITERATIONS.
     */
    private function runSubAgent(Conversation $conversation, Agent $agent, string $task, LlmProvider $provider): string
    {
        $systemPrompt = $this->buildSubAgentPrompt($conversation, $agent);
        $tools = $this->getToolSchemas($agent);

        $subMessages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $task],
        ];

        $iterations = 0;

        while ($iterations < self::MAX_TOOL_ITERATIONS) {
            $response = $provider->chat($subMessages, $tools);

            if (empty($response->toolCalls)) {
                return $response->content ?? '';
            }

            $subMessages[] = [
                'role' => 'assistant',
                'content' => $response->content ?: null,
                'tool_calls' => array_map(fn (array $tc) => [
                    'id' => $tc['id'],
                    'type' => 'function',
                    'function' => [
                        'name' => $tc['name'],
                        'arguments' => json_encode($tc['arguments']),
                    ],
                ], $response->toolCalls),
            ];

            foreach ($response->toolCalls as $toolCall) {
                $result = $this->executeSubAgentToolCall($conversation, $agent, $toolCall);

                $subMessages[] = [
                    'role' => 'tool',
                    'content' => $result->content,
                    'tool_call_id' => $toolCall['id'] ?? '',
                ];
            }

            $iterations++;
        }

        return 'Maximum tool iterations reached for sub-agent.';
    }

    /**
     * Build the system prompt for a sub-agent, including the data source catalog.
     */
    private function buildSubAgentPrompt(Conversation $conversation, Agent $agent): string
    {
        $prompt = $agent->system_prompt;

        $dataSources = $agent->dataSources()
            ->withoutGlobalScopes()
            ->where('data_sources.status', 'ready')
            ->get(['data_sources.id', 'data_sources.name', 'data_sources.type', 'data_sources.description']);

        if ($dataSources->isNotEmpty()) {
            $catalog = $dataSources->map(fn ($ds) => "- [{$ds->type}] {$ds->name} (ID: {$ds->id}): {$ds->description}")->join("\n");
            $prompt .= "\n\nAvailable data sources:\n{$catalog}";
        }

        return $prompt;
    }

    /**
     * Execute a single tool call for a sub-agent and store the result in the conversation.
     *
     * @param  array<string, mixed>  $toolCall
     */
    private function executeSubAgentToolCall(Conversation $conversation, Agent $agent, array $toolCall): ToolResult
    {
        $toolSlug = $toolCall['name'] ?? '';

        try {
            $tool = $this->toolRegistry->get($toolSlug);
            $dataSource = $this->resolveDataSourceForTool($conversation, $toolCall['arguments'] ?? []);
            $result = $tool->execute($toolCall['arguments'] ?? [], $dataSource);
        } catch (\Throwable $e) {
            $result = ToolResult::error($e->getMessage());
        }

        $this->storeMessage($conversation, 'tool', $result->content, $agent->id, metadata: [
            'tool_call_id' => $toolCall['id'] ?? '',
            'tool_name' => $toolSlug,
            'success' => $result->success,
            'data' => $result->data,
            'sub_agent' => true,
        ]);

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getToolSchemas(Agent $agent): array
    {
        $tools = $this->toolRegistry->forAgent($agent);

        return $tools->map(fn (ToolInterface $tool) => [
            'slug' => $tool->slug(),
            'description' => $tool->description(),
            'input_schema' => $tool->inputSchema(),
        ])->all();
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

    /**
     * @param  list<array<string, mixed>>  $delegations
     * @return list<array<string, mixed>>
     */
    private function formatToolCalls(array $delegations): array
    {
        return array_map(fn (array $d) => [
            'id' => $d['id'] ?? '',
            'type' => 'function',
            'function' => [
                'name' => 'delegate_to_agent',
                'arguments' => json_encode($d['arguments'] ?? []),
            ],
        ], $delegations);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function formatToolCallsFromResponse(LlmResponse $response): array
    {
        return array_map(fn (array $tc) => [
            'id' => $tc['id'],
            'type' => 'function',
            'function' => [
                'name' => $tc['name'],
                'arguments' => json_encode($tc['arguments']),
            ],
        ], $response->toolCalls);
    }

    /**
     * @param  array<string, mixed>  $delegation
     * @return array<string, mixed>
     */
    private function parseDelegationArgs(array $delegation): array
    {
        $args = $delegation['arguments'] ?? [];

        if (is_string($args)) {
            return json_decode($args, true) ?: [];
        }

        return $args;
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
                'arguments' => [],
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
