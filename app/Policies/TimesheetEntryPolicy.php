<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\TimesheetEntry;
use App\Models\User;

class TimesheetEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, TimesheetEntry $timesheetEntry): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $user->id === $timesheetEntry->user_id;
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [UserRole::SuperAdmin, UserRole::Admin, UserRole::Employee], true);
    }

    public function update(User $user, TimesheetEntry $timesheetEntry): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $user->id === $timesheetEntry->user_id;
    }

    public function delete(User $user, TimesheetEntry $timesheetEntry): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $user->id === $timesheetEntry->user_id;
    }
}
