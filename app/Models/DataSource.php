<?php

namespace App\Models;

use App\Concerns\BelongsToTeam;
use App\Services\Connectors\ConnectorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataSource extends Model
{
    /** @use HasFactory<\Database\Factories\DataSourceFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'team_id',
        'name',
        'description',
        'type',
        'status',
        'configuration',
        'ai_context',
        'schema_cache',
        'schema_cached_at',
        'error_message',
        'allowed_tables',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'configuration' => 'encrypted:array',
            'schema_cache' => 'array',
            'schema_cached_at' => 'datetime',
            'allowed_tables' => 'array',
        ];
    }

    /**
     * @return BelongsToMany<Agent, $this>
     */
    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(Agent::class, 'agent_data_source')
            ->withPivot('priority')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeReady(Builder $query): Builder
    {
        return $query->where('status', 'ready');
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Refresh the cached schema metadata from the database connector.
     */
    public function refreshSchemaCache(): void
    {
        if ($this->type !== 'database') {
            return;
        }

        try {
            $connector = app(ConnectorFactory::class)->make($this);
            $metadata = $connector->getMetadata($this);

            $this->update([
                'schema_cache' => $metadata,
                'schema_cached_at' => now(),
            ]);
        } catch (\Throwable) {
            // Schema cache is best-effort; don't block data source creation
        }
    }
}
