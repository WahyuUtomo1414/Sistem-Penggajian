<?php

namespace App\Policies;

use App\Enums\PayrollStatus;
use App\Models\TransAttendance;
use App\Models\TransPayrollHd;
use App\Models\User;

class TransAttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:TransAttendance');
    }

    public function view(User $user, TransAttendance $attendance): bool
    {
        return $user->can('View:TransAttendance');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:TransAttendance');
    }

    public function update(User $user, TransAttendance $attendance): bool
    {
        if (! $user->can('Update:TransAttendance')) {
            return false;
        }

        return ! $this->isLockedByPayroll($attendance);
    }

    public function delete(User $user, TransAttendance $attendance): bool
    {
        if (! $user->can('Delete:TransAttendance')) {
            return false;
        }

        return ! $this->isLockedByPayroll($attendance);
    }

    public function restore(User $user, TransAttendance $attendance): bool
    {
        if (! $user->can('Restore:TransAttendance')) {
            return false;
        }

        return ! $this->isLockedByPayroll($attendance);
    }

    public function forceDelete(User $user, TransAttendance $attendance): bool
    {
        return false;
    }

    protected function isLockedByPayroll(TransAttendance $attendance): bool
    {
        if ($attendance->period === null) {
            return false;
        }

        return TransPayrollHd::query()
            ->whereDate('period', $attendance->period->toDateString())
            ->whereHas('status', function ($query): void {
                $query->where('type', PayrollStatus::TYPE)
                    ->whereIn('code', [PayrollStatus::Approved->value, PayrollStatus::Paid->value]);
            })
            ->exists();
    }
}
