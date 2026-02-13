<?php

namespace App\Services\Tools;

use App\Contracts\ToolInterface;
use App\Models\Agent;
use Illuminate\Support\Collection;

class ToolRegistry
{
    /**
     * @var array<string, ToolInterface>
     */
    private array $tools = [];

    public function register(ToolInterface $tool): void
    {
        $this->tools[$tool->slug()] = $tool;
    }

    public function get(string $slug): ToolInterface
    {
        if (! isset($this->tools[$slug])) {
            throw new \InvalidArgumentException("Tool not found: {$slug}");
        }

        return $this->tools[$slug];
    }

    /**
     * @return Collection<int, ToolInterface>
     */
    public function all(): Collection
    {
        return collect(array_values($this->tools));
    }

    /**
     * @return Collection<int, ToolInterface>
     */
    public function forAgent(Agent $agent): Collection
    {
        $toolSlugs = $agent->tools()->pluck('slug')->all();

        return $this->all()->filter(
            fn (ToolInterface $tool) => in_array($tool->slug(), $toolSlugs),
        )->values();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function configurationForAgent(Agent $agent): array
    {
        $configurations = [];

        foreach ($agent->tools as $tool) {
            $config = $tool->pivot?->configuration;

            if (is_array($config) && count($config) > 0) {
                $configurations[$tool->slug] = $config;
            }
        }

        return $configurations;
    }
}
