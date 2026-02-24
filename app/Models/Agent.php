<?php

namespace App\Models;

use App\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Agent extends Model
{
    /** @use HasFactory<\Database\Factories\AgentFactory> */
    use BelongsToTeam, HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'system_prompt',
        'prompt_persona',
        'prompt_instructions',
        'prompt_constraints',
        'prompt_output_format',
        'icon',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<DataSource, $this>
     */
    public function dataSources(): BelongsToMany
    {
        return $this->belongsToMany(DataSource::class, 'agent_data_source')
            ->withPivot('priority')
            ->withTimestamps()
            ->orderByPivot('priority');
    }

    /**
     * @return BelongsToMany<Tool, $this>
     */
    public function tools(): BelongsToMany
    {
        return $this->belongsToMany(Tool::class, 'agent_tool')
            ->withPivot('configuration')
            ->withTimestamps()
            ->using(AgentToolPivot::class);
    }

    /**
     * @return HasMany<AgentMemory, $this>
     */
    public function memories(): HasMany
    {
        return $this->hasMany(AgentMemory::class);
    }

    /**
     * Build the system prompt from structured fields or return the raw prompt.
     */
    public function assembleSystemPrompt(): string
    {
        if (! empty($this->system_prompt)) {
            return $this->system_prompt;
        }

        $sections = [];

        if (! empty($this->prompt_persona)) {
            $sections[] = "You are {$this->prompt_persona}.";
        }

        if (! empty($this->prompt_instructions)) {
            $sections[] = "## Instructions\n{$this->prompt_instructions}";
        }

        if (! empty($this->prompt_constraints)) {
            $sections[] = "## Constraints\n{$this->prompt_constraints}";
        }

        if (! empty($this->prompt_output_format)) {
            $sections[] = "## Output Format\n{$this->prompt_output_format}";
        }

        return implode("\n\n", $sections);
    }
}
