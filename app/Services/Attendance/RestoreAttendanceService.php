<?php

namespace App\Services\Attendance;

use App\Models\TransAttendance;
use App\Services\Shared\PayrollPeriodLockService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RestoreAttendanceService
{
    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
    ) {}

    public function execute(TransAttendance $attendance): TransAttendance
    {
        Gate::authorize('restore', $attendance);

        return DB::transaction(function () use ($attendance): TransAttendance {
            $this->periodLockService->lockPeriod($attendance->period);
            $this->periodLockService->assertPeriodNotLockedForAttendance($attendance->period);

            $locked = TransAttendance::withTrashed()->whereKey($attendance->getKey())->lockForUpdate()->firstOrFail();
            $locked->restore();

            activity('attendance')
                ->causedBy(Auth::user())
                ->performedOn($locked)
                ->withProperties([
                    'employee_id' => $locked->employee_id,
                    'period' => $locked->period->toDateString(),
                ])
                ->log('Rekap absensi dipulihkan');

            return $locked->refresh();
        }, attempts: 3);
    }
}
