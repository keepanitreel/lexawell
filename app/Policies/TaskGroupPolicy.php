<?php

namespace App\Policies;

use App\Models\TaskGroup;
use App\Models\User;

class TaskGroupPolicy
{
    /**
     * Determine whether the user can view any task groups.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the task group.
     */
    public function view(User $user, TaskGroup $taskGroup): bool
    {
        if (! $taskGroup->is_shared && $taskGroup->user_id === $user->id) {
            return true;
        }

        if ($taskGroup->is_shared && $taskGroup->team_id) {
            return $user->teams()->where('teams.id', $taskGroup->team_id)->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can create task groups.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the task group.
     */
    public function update(User $user, TaskGroup $taskGroup): bool
    {
        if ($taskGroup->user_id === $user->id) {
            return true;
        }

        if ($taskGroup->is_shared && $taskGroup->team_id) {
            return $user->teams()
                ->where('teams.id', $taskGroup->team_id)
                ->wherePivotIn('role', ['owner', 'admin'])
                ->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can delete the task group.
     */
    public function delete(User $user, TaskGroup $taskGroup): bool
    {
        return $this->update($user, $taskGroup);
    }
}
