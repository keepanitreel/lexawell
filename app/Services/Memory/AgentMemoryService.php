<?php

namespace App\Services\Memory;

use App\Models\AgentMemory;
use App\Models\ApiCredential;
use App\Services\Indexing\EmbeddingService;
use Illuminate\Support\Facades\DB;

class AgentMemoryService
{
    private const MAX_PROMPT_TOKENS = 800;

    private const SEMANTIC_DEDUP_THRESHOLD = 0.10;

    public function __construct(
        private EmbeddingService $embeddingService,
    ) {}

    /**
     * Save a memory for an agent, with hash and semantic deduplication.
     */
    public function save(
        int $teamId,
        int $agentId,
        string $content,
        string $category = 'fact',
        ?int $conversationId = null,
    ): AgentMemory|false {
        $contentHash = AgentMemory::hashContent($content);

        // Hash-based exact dedup
        $exists = AgentMemory::withoutGlobalScopes()
            ->where('team_id', $teamId)
            ->where('agent_id', $agentId)
            ->where('content_hash', $contentHash)
            ->exists();

        if ($exists) {
            return false;
        }

        $credential = $this->resolveCredential($teamId);
        if (! $credential) {
            return false;
        }

        $embedding = $this->embeddingService->embed($content, $credential);

        // Semantic dedup — check if a very similar memory already exists
        if ($this->hasSimilarMemory($teamId, $agentId, $embedding)) {
            return false;
        }

        $embeddingValue = $this->formatEmbeddingForStorage($embedding);

        return AgentMemory::withoutGlobalScopes()->create([
            'team_id' => $teamId,
            'agent_id' => $agentId,
            'conversation_id' => $conversationId,
            'content' => $content,
            'embedding' => $embeddingValue,
            'category' => $category,
            'content_hash' => $contentHash,
        ]);
    }

    /**
     * Recall relevant memories for a given query.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, AgentMemory>
     */
    public function recall(int $teamId, int $agentId, string $query): \Illuminate\Database\Eloquent\Collection
    {
        $credential = $this->resolveCredential($teamId);
        if (! $credential) {
            return AgentMemory::withoutGlobalScopes()->where('id', 0)->get();
        }

        $embedding = $this->embeddingService->embed($query, $credential);

        $memories = AgentMemory::withoutGlobalScopes()
            ->where('team_id', $teamId)
            ->where('agent_id', $agentId)
            ->similarTo($embedding)
            ->get();

        // Bump recall stats
        if ($memories->isNotEmpty()) {
            AgentMemory::withoutGlobalScopes()
                ->whereIn('id', $memories->pluck('id'))
                ->update([
                    'recall_count' => DB::raw('recall_count + 1'),
                    'last_recalled_at' => now(),
                ]);
        }

        return $memories;
    }

    /**
     * Format recalled memories for injection into the system prompt.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, AgentMemory>  $memories
     */
    public function formatForPrompt(\Illuminate\Database\Eloquent\Collection $memories): string
    {
        if ($memories->isEmpty()) {
            return '';
        }

        $lines = ["## Recalled Memories\nRelevant facts from previous conversations:\n"];
        $tokenEstimate = 15; // Header tokens

        foreach ($memories as $memory) {
            $line = "- [{$memory->category}] {$memory->content}";
            $lineTokens = (int) ceil(mb_strlen($line) / 4);

            if ($tokenEstimate + $lineTokens > self::MAX_PROMPT_TOKENS) {
                break;
            }

            $lines[] = $line;
            $tokenEstimate += $lineTokens;
        }

        return implode("\n", $lines);
    }

    /**
     * Check if a semantically similar memory already exists.
     *
     * @param  list<float>  $embedding
     */
    private function hasSimilarMemory(int $teamId, int $agentId, array $embedding): bool
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return false;
        }

        return AgentMemory::withoutGlobalScopes()
            ->where('team_id', $teamId)
            ->where('agent_id', $agentId)
            ->similarTo($embedding, self::SEMANTIC_DEDUP_THRESHOLD, 1)
            ->exists();
    }

    /**
     * Format an embedding array for database storage.
     *
     * @param  list<float>  $embedding
     */
    private function formatEmbeddingForStorage(array $embedding): string
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            return '['.implode(',', $embedding).']';
        }

        return json_encode($embedding);
    }

    private function resolveCredential(int $teamId): ?ApiCredential
    {
        return ApiCredential::withoutGlobalScopes()
            ->where('team_id', $teamId)
            ->where('is_default', true)
            ->first();
    }
}
