<?php

namespace App\Models;

use App\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class TaskGroup extends Model
{
    /** @use HasFactory<\Database\Factories\TaskGroupFactory> */
    use BelongsToTeam, HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'team_id',
        'user_id',
        'name',
        'slug',
        'description',
        'orchestrator_prompt',
        'icon',
        'is_shared',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_shared' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TaskGroup $taskGroup): void {
            if (empty($taskGroup->slug)) {
                $taskGroup->slug = Str::slug($taskGroup->name);
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Agent, $this>
     */
    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(Agent::class, 'task_group_agent')
            ->withPivot(['role_description', 'sort_order'])
            ->orderByPivot('sort_order')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Conversation, $this>
     */
    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeShared(Builder $query): Builder
    {
        return $query->where('is_shared', true);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePersonal(Builder $query): Builder
    {
        return $query->where('is_shared', false);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeAvailableFor(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $q) use ($user): void {
            $q->where(function (Builder $q) use ($user): void {
                $q->where('is_shared', true);
                $team = $user->currentTeam();
                if ($team) {
                    $q->where('team_id', $team->id);
                }
            })->orWhere(function (Builder $q) use ($user): void {
                $q->where('is_shared', false)
                    ->where('user_id', $user->id);
            });
        });
    }
}
