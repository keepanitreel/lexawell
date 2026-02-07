<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamUsage extends Model
{
    protected $table = 'team_usage';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'team_id',
        'period_start',
        'period_end',
        'messages_sent',
        'storage_bytes',
        'data_sources_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'messages_sent' => 'integer',
            'storage_bytes' => 'integer',
            'data_sources_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Get or create the usage record for the current billing period.
     */
    public static function currentForTeam(Team $team): self
    {
        $periodStart = now()->startOfMonth()->format('Y-m-d');
        $periodEnd = now()->endOfMonth()->format('Y-m-d');

        return self::firstOrCreate(
            ['team_id' => $team->id, 'period_start' => $periodStart],
            [
                'period_end' => $periodEnd,
                'messages_sent' => 0,
                'storage_bytes' => 0,
                'data_sources_count' => 0,
            ],
        );
    }

    /**
     * Increment a usage metric.
     */
    public function incrementMetric(string $metric, int $amount = 1): void
    {
        $this->increment($metric, $amount);
    }

    /**
     * Check if the team has reached a specific limit.
     */
    public function hasReachedLimit(string $metric): bool
    {
        $limits = config("plans.{$this->team->plan}.limits", []);

        $limitMap = [
            'messages_sent' => 'messages_per_month',
            'data_sources_count' => 'data_sources',
            'storage_bytes' => 'storage_mb',
        ];

        $configKey = $limitMap[$metric] ?? $metric;
        $limit = $limits[$configKey] ?? null;

        if ($limit === null) {
            return false;
        }

        $currentValue = $this->getAttribute($metric);

        if ($configKey === 'storage_mb') {
            $limit = $limit * 1024 * 1024;
        }

        return $currentValue >= $limit;
    }
}
