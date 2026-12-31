<?php

namespace App\Services\Payroll;

use App\Models\TransPayrollHd;
use App\Services\Shared\PayrollPeriodLockService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeletePayrollService
{
    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
    ) {}

    public function execute(TransPayrollHd $header): void
    {
        Gate::authorize('delete', $header);

        DB::transaction(function () use ($header): void {
            $this->periodLockService->lockPeriod($header->period);

            $lockedHeader = TransPayrollHd::query()
                ->with('status')
                ->whereKey($header->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedHeader === null || ! $lockedHeader->isDraft()) {
                throw new DomainException('Hanya batch penggajian berstatus Draft yang dapat dihapus.');
            }

            $details = $lockedHeader->details()->orderBy('id')->lockForUpdate()->get();
            $affectedCount = $details->count();

            foreach ($details as $detail) {
                $detail->delete();
            }

            $lockedHeader->delete();

            activity('payroll')
                ->causedBy(Auth::user())
                ->performedOn($lockedHeader)
                ->withProperties([
                    'code' => $lockedHeader->code,
                    'period' => $lockedHeader->period->toDateString(),
                    'details_count' => $affectedCount,
                ])
                ->log('Batch penggajian draft dihapus (soft delete)');
        }, attempts: 3);
    }
}
