<?php

namespace App\Models;

use App\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class AgentMemory extends Model
{
    /** @use HasFactory<\Database\Factories\AgentMemoryFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'team_id',
        'agent_id',
        'conversation_id',
        'content',
        'embedding',
        'category',
        'content_hash',
        'recall_count',
        'last_recalled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recall_count' => 'integer',
            'last_recalled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    /**
     * @return BelongsTo<Conversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Find memories similar to the given embedding vector using cosine distance.
     *
     * @param  Builder<AgentMemory>  $query
     * @param  list<float>  $embedding
     * @return Builder<AgentMemory>
     */
    public function scopeSimilarTo(Builder $query, array $embedding, float $maxDistance = 0.25, int $limit = 5): Builder
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return $query->limit($limit);
        }

        $vector = '['.implode(',', $embedding).']';

        return $query
            ->selectRaw('*, (embedding <=> ?) as distance', [$vector])
            ->whereRaw('(embedding <=> ?) < ?', [$vector, $maxDistance])
            ->orderByRaw('embedding <=> ?', [$vector])
            ->limit($limit);
    }

    /**
     * Generate a content hash for deduplication.
     */
    public static function hashContent(string $content): string
    {
        $normalized = mb_strtolower(trim(preg_replace('/\s+/', ' ', $content)));

        return hash('sha256', $normalized);
    }
}
