<?php

namespace App\Concerns;

use App\Models\Team;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * @mixin \Illuminate\Database\Eloquent\Model
 */
trait BelongsToTeam
{
    protected static function bootBelongsToTeam(): void
    {
        static::addGlobalScope('team', function (Builder $builder): void {
            $user = Auth::user();

            if ($user) {
                $team = $user->currentTeam();

                if ($team) {
                    $builder->where($builder->getModel()->getTable().'.team_id', $team->id);
                }
            }
        });

        static::creating(function ($model): void {
            if (empty($model->team_id)) {
                $user = Auth::user();

                if ($user) {
                    $team = $user->currentTeam();

                    if ($team) {
                        $model->team_id = $team->id;
                    }
                }
            }
        });
    }

    /**
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForTeam(Builder $query, Team $team): Builder
    {
        return $query->where($this->getTable().'.team_id', $team->id);
    }
}
