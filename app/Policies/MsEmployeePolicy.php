<?php

namespace App\Policies;

use App\Models\MsEmployee;
use App\Models\User;

class MsEmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:MsEmployee');
    }

    public function view(User $user, MsEmployee $employee): bool
    {
        return $user->can('View:MsEmployee');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:MsEmployee');
    }

    public function update(User $user, MsEmployee $employee): bool
    {
        return $user->can('Update:MsEmployee');
    }

    public function delete(User $user, MsEmployee $employee): bool
    {
        if (! $user->can('Delete:MsEmployee')) {
            return false;
        }

        if ($employee->user()->exists()) {
            return false;
        }

        if ($employee->attendances()->withTrashed()->exists()) {
            return false;
        }

        return ! $employee->payrollDetails()->withTrashed()->exists();
    }

    public function restore(User $user, MsEmployee $employee): bool
    {
        return $user->can('Restore:MsEmployee');
    }

    public function forceDelete(User $user, MsEmployee $employee): bool
    {
        return false;
    }
}
