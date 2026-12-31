<?php

namespace App\Services\Payroll;

use App\Enums\PayrollStatus;
use App\Models\MsStatus;
use App\Models\TransPayrollHd;
use App\Services\Shared\PayrollPeriodLockService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MarkPayrollPaidService
{
    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
    ) {}

    public function execute(TransPayrollHd $header, string $paymentDate): TransPayrollHd
    {
        Gate::authorize('markPaid', $header);

        if (trim($paymentDate) === '') {
            throw ValidationException::withMessages([
                'payment_date' => ['Tanggal pembayaran aktual wajib diisi.'],
            ]);
        }

        $parsedDate = Carbon::parse($paymentDate)->startOfDay();

        if ($parsedDate->gt(now()->startOfDay())) {
            throw ValidationException::withMessages([
                'payment_date' => ['Tanggal pembayaran aktual tidak boleh melewati tanggal hari ini.'],
            ]);
        }

        return DB::transaction(function () use ($header, $parsedDate): TransPayrollHd {
            $this->periodLockService->lockPeriod($header->period);

            $lockedHeader = TransPayrollHd::query()
                ->with('status')
                ->whereKey($header->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedHeader === null || ! $lockedHeader->isApproved()) {
                throw new DomainException('Hanya batch berstatus Disahkan yang dapat ditandai Dibayar.');
            }

            if ($lockedHeader->approved_by === null || $lockedHeader->approved_at === null) {
                throw new DomainException('Metadata pengesahan tidak lengkap. Batch tidak dapat ditandai Dibayar.');
            }

            if ($parsedDate->lt($lockedHeader->approved_at->copy()->startOfDay())) {
                throw ValidationException::withMessages([
                    'payment_date' => ['Tanggal pembayaran aktual tidak boleh sebelum tanggal pengesahan.'],
                ]);
            }

            $paidStatus = MsStatus::findPayrollStatus(PayrollStatus::Paid);

            $lockedHeader->update([
                'status_id' => $paidStatus->id,
                'paid_by' => Auth::id(),
                'paid_at' => now(),
                'payment_date' => $parsedDate->toDateString(),
            ]);

            activity('payroll')
                ->causedBy(Auth::user())
                ->performedOn($lockedHeader)
                ->withProperties([
                    'code' => $lockedHeader->code,
                    'period' => $lockedHeader->period->toDateString(),
                    'status_before' => PayrollStatus::Approved->value,
                    'status_after' => PayrollStatus::Paid->value,
                    'payment_date' => $parsedDate->toDateString(),
                    'total_net' => $lockedHeader->total_net,
                ])
                ->log('Batch penggajian ditandai Dibayar');

            return $lockedHeader->refresh()->load(['status', 'approvedBy', 'paidBy']);
        }, attempts: 3);
    }
}
