<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Team $team): bool
    {
        return $this->userBelongsToTeam($user, $team);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Team $team): bool
    {
        return $this->userHasRole($user, $team, ['owner', 'admin']);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Team $team): bool
    {
        return $this->userHasRole($user, $team, ['owner']);
    }

    /**
     * Check if the user belongs to the team.
     */
    private function userBelongsToTeam(User $user, Team $team): bool
    {
        return $user->teams()->where('teams.id', $team->id)->exists();
    }

    /**
     * Check if the user has one of the given roles on the team.
     *
     * @param  list<string>  $roles
     */
    private function userHasRole(User $user, Team $team, array $roles): bool
    {
        return $user->teams()
            ->where('teams.id', $team->id)
            ->wherePivotIn('role', $roles)
            ->exists();
    }
}
