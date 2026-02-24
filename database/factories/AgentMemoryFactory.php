<?php

namespace Database\Factories;

use App\Models\Agent;
use App\Models\AgentMemory;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AgentMemory>
 */
class AgentMemoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'team_id' => Team::factory(),
            'agent_id' => Agent::factory(),
            'content' => fake()->sentence(),
            'category' => 'fact',
            'content_hash' => fn (array $attributes) => AgentMemory::hashContent($attributes['content']),
            'recall_count' => 0,
            'last_recalled_at' => null,
        ];
    }

    public function recalled(int $times = 3): static
    {
        return $this->state(fn () => [
            'recall_count' => $times,
            'last_recalled_at' => now(),
        ]);
    }

    /**
     * @param  'fact'|'preference'|'correction'|'insight'  $category
     */
    public function category(string $category): static
    {
        return $this->state(fn () => [
            'category' => $category,
        ]);
    }
}
