<?php

namespace App\Policies;

use App\Models\TransPayrollDt;
use App\Models\User;

class TransPayrollDtPolicy
{
    public function view(User $user, TransPayrollDt $detail): bool
    {
        if ($detail->trashed() || $detail->header === null || $detail->header->trashed()) {
            return false;
        }

        if ($user->can('View:TransPayrollHd')) {
            return true;
        }

        return $this->canAccessOwnPaidSlip($user, $detail);
    }

    public function download(User $user, TransPayrollDt $detail): bool
    {
        if ($detail->trashed() || $detail->header === null || $detail->header->trashed()) {
            return false;
        }

        if ($user->can('Download:TransPayrollDt')) {
            return true;
        }

        return $this->canAccessOwnPaidSlip($user, $detail);
    }

    public function update(User $user, TransPayrollDt $detail): bool
    {
        if ($detail->trashed() || $detail->header === null || $detail->header->trashed()) {
            return false;
        }

        return $user->can('UpdateDetail:TransPayrollHd') && $detail->header->isDraft();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, TransPayrollDt $detail): bool
    {
        return false;
    }

    public function restore(User $user, TransPayrollDt $detail): bool
    {
        return false;
    }

    public function forceDelete(User $user, TransPayrollDt $detail): bool
    {
        return false;
    }

    protected function canAccessOwnPaidSlip(User $user, TransPayrollDt $detail): bool
    {
        if (! $user->can('Access:MyPayslips')) {
            return false;
        }

        if ($user->employee_id === null || (int) $detail->employee_id !== (int) $user->employee_id) {
            return false;
        }

        return $detail->header->isPaid();
    }
}
