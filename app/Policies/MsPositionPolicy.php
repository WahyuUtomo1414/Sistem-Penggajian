<?php

namespace App\Policies;

use App\Models\MsPosition;
use App\Models\User;

class MsPositionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:MsPosition');
    }

    public function view(User $user, MsPosition $position): bool
    {
        return $user->can('View:MsPosition');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:MsPosition');
    }

    public function update(User $user, MsPosition $position): bool
    {
        return $user->can('Update:MsPosition');
    }

    public function delete(User $user, MsPosition $position): bool
    {
        if (! $user->can('Delete:MsPosition')) {
            return false;
        }

        return ! $position->employees()->withTrashed()->exists();
    }

    public function restore(User $user, MsPosition $position): bool
    {
        return $user->can('Restore:MsPosition');
    }

    public function forceDelete(User $user, MsPosition $position): bool
    {
        return false;
    }
}
