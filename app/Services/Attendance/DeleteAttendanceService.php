<?php

namespace App\Services\Attendance;

use App\Models\TransAttendance;
use App\Services\Shared\PayrollPeriodLockService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteAttendanceService
{
    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
    ) {}

    public function execute(TransAttendance $attendance): void
    {
        Gate::authorize('delete', $attendance);

        DB::transaction(function () use ($attendance): void {
            $this->periodLockService->lockPeriod($attendance->period);
            $this->periodLockService->assertPeriodNotLockedForAttendance($attendance->period);

            $locked = TransAttendance::query()->whereKey($attendance->getKey())->lockForUpdate()->firstOrFail();
            $locked->delete();

            activity('attendance')
                ->causedBy(Auth::user())
                ->performedOn($locked)
                ->withProperties([
                    'employee_id' => $locked->employee_id,
                    'period' => $locked->period->toDateString(),
                ])
                ->log('Rekap absensi dihapus (soft delete)');
        }, attempts: 3);
    }
}
