<?php

namespace App\Services\Tools;

use App\Contracts\ToolInterface;
use App\Models\DataSource;
use App\Services\Memory\AgentMemoryService;

class SaveMemoryTool implements ToolInterface
{
    private ?int $teamId = null;

    private ?int $agentId = null;

    private ?int $conversationId = null;

    public function __construct(
        private AgentMemoryService $memoryService,
    ) {}

    public function name(): string
    {
        return 'Save Memory';
    }

    public function slug(): string
    {
        return 'save_memory';
    }

    public function description(): string
    {
        return 'Save an important fact, insight, or user preference to long-term memory so it can be recalled in future conversations. Use this when you discover something noteworthy about the data or the user\'s needs.';
    }

    /**
     * @return array<string, mixed>
     */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'content' => [
                    'type' => 'string',
                    'description' => 'The fact, insight, or preference to remember. Be specific and concise.',
                    'maxLength' => 1000,
                ],
                'category' => [
                    'type' => 'string',
                    'enum' => ['fact', 'preference', 'correction', 'insight'],
                    'description' => 'The type of memory: fact (data observation), preference (user preference), correction (error correction), insight (derived conclusion).',
                    'default' => 'fact',
                ],
            ],
            'required' => ['content'],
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
                'saved' => ['type' => 'boolean'],
                'reason' => ['type' => 'string'],
            ],
        ];
    }

    /**
     * Set the execution context (team, agent, conversation).
     * Returns a new instance with context set, leaving the original clean.
     */
    public function withContext(int $teamId, int $agentId, ?int $conversationId = null): static
    {
        $instance = clone $this;
        $instance->teamId = $teamId;
        $instance->agentId = $agentId;
        $instance->conversationId = $conversationId;

        return $instance;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function execute(array $input, ?DataSource $dataSource = null): ToolResult
    {
        if (! $this->teamId || ! $this->agentId) {
            return ToolResult::error('Memory context (team and agent) is required. This is an internal error.');
        }

        $content = trim($input['content'] ?? '');
        if (empty($content)) {
            return ToolResult::error('Memory content is required.');
        }

        if (mb_strlen($content) > 1000) {
            return ToolResult::error('Memory content must be 1000 characters or fewer.');
        }

        $category = $input['category'] ?? 'fact';
        if (! in_array($category, ['fact', 'preference', 'correction', 'insight'])) {
            $category = 'fact';
        }

        try {
            $memory = $this->memoryService->save(
                $this->teamId,
                $this->agentId,
                $content,
                $category,
                $this->conversationId,
            );

            if ($memory === false) {
                return ToolResult::success(
                    'This memory already exists or is very similar to an existing one. No duplicate saved.',
                    ['saved' => false, 'reason' => 'duplicate'],
                );
            }

            return ToolResult::success(
                "Memory saved: \"{$content}\"",
                ['saved' => true, 'reason' => 'created'],
            );
        } catch (\Throwable $e) {
            return ToolResult::error("Failed to save memory: {$e->getMessage()}");
        }
    }
}
