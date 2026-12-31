<?php

namespace App\Services\Payroll;

use App\Models\TransPayrollHd;
use App\Services\Shared\PayrollPeriodLockService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RestorePayrollService
{
    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
        protected PayrollRosterResolver $rosterResolver,
    ) {}

    /**
     * @return array{payroll: TransPayrollHd, needs_recalculate: bool, differences: list<string>}
     */
    public function execute(TransPayrollHd $header): array
    {
        Gate::authorize('restore', $header);

        return DB::transaction(function () use ($header): array {
            $this->periodLockService->lockPeriod($header->period);

            $lockedHeader = TransPayrollHd::withTrashed()
                ->with('status')
                ->whereKey($header->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedHeader === null || ! $lockedHeader->trashed() || ! $lockedHeader->isDraft()) {
                throw new DomainException('Hanya batch penggajian draft yang terhapus yang dapat dipulihkan.');
            }

            $lockedHeader->restore();

            $trashedDetails = $lockedHeader->details()->onlyTrashed()->orderBy('id')->lockForUpdate()->get();

            foreach ($trashedDetails as $detail) {
                $detail->restore();
            }

            $lockedHeader = $this->rosterResolver->recomputeHeaderTotals($lockedHeader);

            $differences = [];

            try {
                $resolved = $this->rosterResolver->resolveForPeriod($lockedHeader->period, requireCompleteAttendance: false);
                $differences = $this->rosterResolver->detectSourceDifferences(
                    $lockedHeader,
                    $resolved['eligible'],
                    $resolved['attendances'],
                );
            } catch (DomainException $exception) {
                $differences[] = $exception->getMessage();
            }

            activity('payroll')
                ->causedBy(Auth::user())
                ->performedOn($lockedHeader)
                ->withProperties([
                    'code' => $lockedHeader->code,
                    'period' => $lockedHeader->period->toDateString(),
                    'restored_details_count' => $trashedDetails->count(),
                    'needs_recalculate' => $differences !== [],
                ])
                ->log('Batch penggajian draft dipulihkan');

            return [
                'payroll' => $lockedHeader->refresh()->load(['status', 'details']),
                'needs_recalculate' => $differences !== [],
                'differences' => $differences,
            ];
        }, attempts: 3);
    }
}
