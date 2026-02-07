<?php

namespace App\Policies;

use App\Models\DataSource;
use App\Models\User;

class DataSourcePolicy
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
    public function view(User $user, DataSource $dataSource): bool
    {
        return $this->userBelongsToTeam($user, $dataSource);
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
    public function update(User $user, DataSource $dataSource): bool
    {
        return $this->userHasRole($user, $dataSource, ['owner', 'admin']);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, DataSource $dataSource): bool
    {
        return $this->userHasRole($user, $dataSource, ['owner', 'admin']);
    }

    private function userBelongsToTeam(User $user, DataSource $dataSource): bool
    {
        return $user->teams()->where('teams.id', $dataSource->team_id)->exists();
    }

    /**
     * @param  list<string>  $roles
     */
    private function userHasRole(User $user, DataSource $dataSource, array $roles): bool
    {
        return $user->teams()
            ->where('teams.id', $dataSource->team_id)
            ->wherePivotIn('role', $roles)
            ->exists();
    }
}
