<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        return $user->isManager() || $this->isAssignedToTask($user, $task);
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, Task $task): bool
    {
        return $user->isManager() || $this->isAssignedToTask($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->isManager();
    }

    public function updateActionItem(User $user, Task $task): bool
    {
        return $this->isAssignedToTask($user, $task);
    }

    private function isAssignedToTask(User $user, Task $task): bool
    {
        if ($task->assigned_to === $user->id) {
            return true;
        }

        return $task->assignees()
            ->where('users.id', $user->id)
            ->exists();
    }
}
