<?php

namespace App\Services\Payroll;

use App\Models\TransPayrollHd;
use App\Services\Shared\PayrollPeriodLockService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdatePayrollNotesService
{
    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
    ) {}

    public function execute(TransPayrollHd $header, ?string $notes): TransPayrollHd
    {
        Gate::authorize('recalculate', $header);

        $normalizedNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

        return DB::transaction(function () use ($header, $normalizedNotes): TransPayrollHd {
            $this->periodLockService->lockPeriod($header->period);

            $lockedHeader = TransPayrollHd::query()
                ->with('status')
                ->whereKey($header->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedHeader === null || ! $lockedHeader->isDraft()) {
                throw new DomainException('Catatan batch hanya dapat diubah ketika status masih Draft.');
            }

            $lockedHeader->update([
                'notes' => $normalizedNotes,
            ]);

            activity('payroll')
                ->causedBy(Auth::user())
                ->performedOn($lockedHeader)
                ->withProperties([
                    'code' => $lockedHeader->code,
                    'notes' => $normalizedNotes,
                ])
                ->log('Catatan batch penggajian diperbarui');

            return $lockedHeader->refresh();
        }, attempts: 3);
    }
}
