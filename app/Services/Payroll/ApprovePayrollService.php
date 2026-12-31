<?php

namespace App\Services\Payroll;

use App\Enums\PayrollStatus;
use App\Models\MsStatus;
use App\Models\TransPayrollHd;
use App\Services\Shared\PayrollPeriodLockService;
use App\Support\MoneyFormatter;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ApprovePayrollService
{
    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
        protected PayrollRosterResolver $rosterResolver,
    ) {}

    public function execute(TransPayrollHd $header): TransPayrollHd
    {
        Gate::authorize('approve', $header);

        return DB::transaction(function () use ($header): TransPayrollHd {
            $this->periodLockService->lockPeriod($header->period);

            $lockedHeader = TransPayrollHd::query()
                ->with('status')
                ->whereKey($header->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedHeader === null || ! $lockedHeader->isDraft()) {
                throw new DomainException('Pengesahan hanya diperbolehkan untuk batch penggajian berstatus Draft.');
            }

            $details = $lockedHeader->details()->orderBy('id')->lockForUpdate()->get();

            if ($details->isEmpty()) {
                throw new DomainException('Batch penggajian harus memiliki minimal satu rincian karyawan sebelum disahkan.');
            }

            $resolved = $this->rosterResolver->resolveForPeriod($lockedHeader->period, requireCompleteAttendance: true);
            $differences = $this->rosterResolver->detectSourceDifferences(
                $lockedHeader,
                $resolved['eligible'],
                $resolved['attendances'],
            );

            if ($differences !== []) {
                throw new DomainException(
                    'Data sumber berubah. Hitung ulang dan periksa kembali sebelum mengesahkan. ('.implode('; ', array_slice($differences, 0, 3)).')'
                );
            }

            $expectedGross = MoneyFormatter::sumCanonical($details->pluck('gross_salary'));
            $expectedDeduction = MoneyFormatter::sumCanonical($details->pluck('total_deduction'));
            $expectedNet = MoneyFormatter::sumCanonical($details->pluck('net_salary'));

            if (
                $lockedHeader->employee_count !== $details->count()
                || MoneyFormatter::toWholeRupiahInt($lockedHeader->total_gross) !== MoneyFormatter::toWholeRupiahInt($expectedGross)
                || MoneyFormatter::toWholeRupiahInt($lockedHeader->total_deduction) !== MoneyFormatter::toWholeRupiahInt($expectedDeduction)
                || MoneyFormatter::toWholeRupiahInt($lockedHeader->total_net) !== MoneyFormatter::toWholeRupiahInt($expectedNet)
            ) {
                throw new DomainException('Total batch tidak konsisten dengan rincian slip. Jalankan Hitung Ulang sebelum mengesahkan.');
            }

            $approvedStatus = MsStatus::findPayrollStatus(PayrollStatus::Approved);

            $lockedHeader->update([
                'status_id' => $approvedStatus->id,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            activity('payroll')
                ->causedBy(Auth::user())
                ->performedOn($lockedHeader)
                ->withProperties([
                    'code' => $lockedHeader->code,
                    'period' => $lockedHeader->period->toDateString(),
                    'status_before' => PayrollStatus::Draft->value,
                    'status_after' => PayrollStatus::Approved->value,
                    'employee_count' => $lockedHeader->employee_count,
                    'total_net' => $lockedHeader->total_net,
                ])
                ->log('Batch penggajian disahkan');

            return $lockedHeader->refresh()->load(['status', 'approvedBy', 'paidBy']);
        }, attempts: 3);
    }
}
