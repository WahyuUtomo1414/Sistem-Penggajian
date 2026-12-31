<?php

namespace App\Services\Payroll;

use App\Enums\PayrollStatus;
use App\Models\MsStatus;
use App\Models\TransPayrollHd;
use App\Services\Shared\PayrollPeriodLockService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReturnPayrollToDraftService
{
    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
    ) {}

    public function execute(TransPayrollHd $header, string $reason): TransPayrollHd
    {
        Gate::authorize('returnToDraft', $header);

        $cleanReason = trim($reason);

        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => ['Alasan pengembalian ke Draft wajib diisi.'],
            ]);
        }

        return DB::transaction(function () use ($header, $cleanReason): TransPayrollHd {
            $this->periodLockService->lockPeriod($header->period);

            $lockedHeader = TransPayrollHd::query()
                ->with('status')
                ->whereKey($header->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedHeader === null || ! $lockedHeader->isApproved()) {
                throw new DomainException('Hanya batch berstatus Disahkan (belum Dibayar) yang dapat dikembalikan ke Draft.');
            }

            $draftStatus = MsStatus::findPayrollStatus(PayrollStatus::Draft);

            $existingNotes = trim((string) ($lockedHeader->notes ?? ''));
            $reasonEntry = '[Kembali ke Draft '.now()->format('d/m/Y H:i').']: '.$cleanReason;
            $updatedNotes = $existingNotes !== '' ? "{$existingNotes}\n{$reasonEntry}" : $reasonEntry;

            $lockedHeader->update([
                'status_id' => $draftStatus->id,
                'approved_by' => null,
                'approved_at' => null,
                'notes' => $updatedNotes,
            ]);

            activity('payroll')
                ->causedBy(Auth::user())
                ->performedOn($lockedHeader)
                ->withProperties([
                    'code' => $lockedHeader->code,
                    'period' => $lockedHeader->period->toDateString(),
                    'status_before' => PayrollStatus::Approved->value,
                    'status_after' => PayrollStatus::Draft->value,
                    'reason' => $cleanReason,
                ])
                ->log('Batch penggajian dikembalikan ke Draft');

            return $lockedHeader->refresh()->load(['status', 'approvedBy', 'paidBy']);
        }, attempts: 3);
    }
}
