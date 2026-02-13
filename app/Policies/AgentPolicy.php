<?php

namespace App\Policies;

use App\Models\Agent;
use App\Models\User;

class AgentPolicy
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
    public function view(User $user, Agent $agent): bool
    {
        return $this->userBelongsToTeam($user, $agent);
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
    public function update(User $user, Agent $agent): bool
    {
        return $this->userHasRole($user, $agent, ['owner', 'admin']);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Agent $agent): bool
    {
        return $this->userHasRole($user, $agent, ['owner', 'admin']);
    }

    private function userBelongsToTeam(User $user, Agent $agent): bool
    {
        return $user->teams()->where('teams.id', $agent->team_id)->exists();
    }

    /**
     * @param  list<string>  $roles
     */
    private function userHasRole(User $user, Agent $agent, array $roles): bool
    {
        return $user->teams()
            ->where('teams.id', $agent->team_id)
            ->wherePivotIn('role', $roles)
            ->exists();
    }
}
