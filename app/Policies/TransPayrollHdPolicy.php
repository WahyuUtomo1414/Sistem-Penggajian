<?php

namespace App\Policies;

use App\Models\TransPayrollHd;
use App\Models\User;

class TransPayrollHdPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:TransPayrollHd');
    }

    public function view(User $user, TransPayrollHd $payroll): bool
    {
        return $user->can('View:TransPayrollHd');
    }

    public function create(User $user): bool
    {
        return $user->can('Generate:TransPayrollHd');
    }

    public function generate(User $user): bool
    {
        return $user->can('Generate:TransPayrollHd');
    }

    public function update(User $user, TransPayrollHd $payroll): bool
    {
        return false;
    }

    public function recalculate(User $user, TransPayrollHd $payroll): bool
    {
        return $user->can('Recalculate:TransPayrollHd') && $payroll->isDraft();
    }

    public function updateDetail(User $user, TransPayrollHd $payroll): bool
    {
        return $user->can('UpdateDetail:TransPayrollHd') && $payroll->isDraft();
    }

    public function approve(User $user, TransPayrollHd $payroll): bool
    {
        return $user->can('Approve:TransPayrollHd') && $payroll->isDraft();
    }

    public function returnToDraft(User $user, TransPayrollHd $payroll): bool
    {
        return $user->can('ReturnToDraft:TransPayrollHd') && $payroll->isApproved();
    }

    public function markPaid(User $user, TransPayrollHd $payroll): bool
    {
        return $user->can('MarkPaid:TransPayrollHd') && $payroll->isApproved();
    }

    public function delete(User $user, TransPayrollHd $payroll): bool
    {
        return $user->can('Delete:TransPayrollHd') && $payroll->isDraft();
    }

    public function restore(User $user, TransPayrollHd $payroll): bool
    {
        return $user->can('Restore:TransPayrollHd') && $payroll->trashed() && $payroll->isDraft();
    }

    public function forceDelete(User $user, TransPayrollHd $payroll): bool
    {
        return false;
    }
}
