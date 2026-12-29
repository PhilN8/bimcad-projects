<?php

namespace App\Policies;

use App\Enums\UserRole;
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
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $task->project->users()->where('users.id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::Admin;
    }

    public function update(User $user, Task $task): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $task->project->users()->where('users.id', $user->id)->exists();
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->role === UserRole::Admin;
    }
}
