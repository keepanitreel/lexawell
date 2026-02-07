<?php

namespace App\Policies;

use App\Models\ApiCredential;
use App\Models\User;

class ApiCredentialPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $this->userBelongsToCurrentTeam($user);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ApiCredential $apiCredential): bool
    {
        return $this->userBelongsToTeam($user, $apiCredential->team_id);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->userHasManageRole($user);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ApiCredential $apiCredential): bool
    {
        return $this->userBelongsToTeam($user, $apiCredential->team_id)
            && $this->userHasManageRole($user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ApiCredential $apiCredential): bool
    {
        return $this->userBelongsToTeam($user, $apiCredential->team_id)
            && $this->userHasManageRole($user);
    }

    private function userBelongsToCurrentTeam(User $user): bool
    {
        $team = $user->currentTeam();

        return $team && $user->teams()->where('teams.id', $team->id)->exists();
    }

    private function userBelongsToTeam(User $user, int $teamId): bool
    {
        return $user->teams()->where('teams.id', $teamId)->exists();
    }

    private function userHasManageRole(User $user): bool
    {
        $team = $user->currentTeam();

        if (! $team) {
            return false;
        }

        return $user->teams()
            ->where('teams.id', $team->id)
            ->wherePivotIn('role', ['owner', 'admin'])
            ->exists();
    }
}
