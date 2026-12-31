<?php

namespace App\Services\Attendance;

use App\Models\MsEmployee;
use App\Models\TransAttendance;
use App\Services\Shared\PayrollPeriodLockService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SaveAttendanceService
{
    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?TransAttendance $attendance = null): TransAttendance
    {
        if ($attendance === null) {
            Gate::authorize('create', TransAttendance::class);
        } else {
            Gate::authorize('update', $attendance);
        }

        $employeeId = $attendance !== null
            ? (int) $attendance->employee_id
            : (int) ($data['employee_id'] ?? 0);

        $periodInput = $attendance !== null
            ? $attendance->period
            : ($data['period'] ?? null);

        if ($attendance !== null) {
            if (isset($data['employee_id']) && (int) $data['employee_id'] !== (int) $attendance->employee_id) {
                throw ValidationException::withMessages([
                    'employee_id' => ['Karyawan pada rekap absensi yang sudah dibuat tidak dapat diubah.'],
                ]);
            }

            if (! empty($data['period'])) {
                $incomingPeriod = $this->periodLockService->normalizePeriod($data['period']);

                if ($incomingPeriod->toDateString() !== $attendance->period->toDateString()) {
                    throw ValidationException::withMessages([
                        'period' => ['Periode pada rekap absensi yang sudah dibuat tidak dapat diubah.'],
                    ]);
                }
            }
        }

        if ($employeeId <= 0 || ! MsEmployee::query()->whereKey($employeeId)->exists()) {
            throw ValidationException::withMessages([
                'employee_id' => ['Karyawan wajib dipilih.'],
            ]);
        }

        if (empty($periodInput)) {
            throw ValidationException::withMessages([
                'period' => ['Periode absensi wajib dipilih.'],
            ]);
        }

        $period = $this->periodLockService->normalizePeriod($periodInput);

        $workingDays = $this->parseDayCount($data['working_days'] ?? null, 'working_days', 'Hari Kerja', 1, 31);
        $presentDays = $this->parseDayCount($data['present_days'] ?? 0, 'present_days', 'Hadir', 0, 31);
        $permissionDays = $this->parseDayCount($data['permission_days'] ?? 0, 'permission_days', 'Izin', 0, 31);
        $sickDays = $this->parseDayCount($data['sick_days'] ?? 0, 'sick_days', 'Sakit', 0, 31);
        $absentDays = $this->parseDayCount($data['absent_days'] ?? 0, 'absent_days', 'Alpa', 0, 31);

        $totalRecorded = $presentDays + $permissionDays + $sickDays + $absentDays;

        if ($totalRecorded !== $workingDays) {
            throw ValidationException::withMessages([
                'working_days' => [
                    "Jumlah kehadiran ({$totalRecorded} hari) harus sama dengan hari kerja ({$workingDays} hari).",
                ],
            ]);
        }

        $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
            ? trim((string) $data['notes'])
            : null;

        try {
            return DB::transaction(function () use (
                $attendance,
                $employeeId,
                $period,
                $workingDays,
                $presentDays,
                $permissionDays,
                $sickDays,
                $absentDays,
                $notes,
            ): TransAttendance {
                $this->periodLockService->lockPeriod($period);
                $this->periodLockService->assertPeriodNotLockedForAttendance($period);

                if ($attendance === null) {
                    $existing = TransAttendance::withTrashed()
                        ->where('employee_id', $employeeId)
                        ->whereDate('period', $period->toDateString())
                        ->lockForUpdate()
                        ->first();

                    if ($existing !== null) {
                        if ($existing->trashed()) {
                            throw new DomainException(
                                'Rekap absensi untuk karyawan dan periode ini berada di data terhapus. Pulihkan data lama melalui filter Data Terhapus.'
                            );
                        }

                        throw ValidationException::withMessages([
                            'employee_id' => ['Rekap absensi untuk karyawan dan periode ini sudah tersedia.'],
                        ]);
                    }

                    $created = TransAttendance::query()->create([
                        'employee_id' => $employeeId,
                        'period' => $period->toDateString(),
                        'working_days' => $workingDays,
                        'present_days' => $presentDays,
                        'permission_days' => $permissionDays,
                        'sick_days' => $sickDays,
                        'absent_days' => $absentDays,
                        'notes' => $notes,
                    ]);

                    activity('attendance')
                        ->causedBy(Auth::user())
                        ->performedOn($created)
                        ->withProperties([
                            'employee_id' => $created->employee_id,
                            'period' => $created->period->toDateString(),
                            'working_days' => $created->working_days,
                            'present_days' => $created->present_days,
                            'permission_days' => $created->permission_days,
                            'sick_days' => $created->sick_days,
                            'absent_days' => $created->absent_days,
                        ])
                        ->log('Rekap absensi baru dibuat');

                    return $created->refresh();
                }

                $locked = TransAttendance::query()->whereKey($attendance->getKey())->lockForUpdate()->firstOrFail();

                $locked->update([
                    'working_days' => $workingDays,
                    'present_days' => $presentDays,
                    'permission_days' => $permissionDays,
                    'sick_days' => $sickDays,
                    'absent_days' => $absentDays,
                    'notes' => $notes,
                ]);

                activity('attendance')
                    ->causedBy(Auth::user())
                    ->performedOn($locked)
                    ->withProperties([
                        'employee_id' => $locked->employee_id,
                        'period' => $locked->period->toDateString(),
                        'working_days' => $locked->working_days,
                        'present_days' => $locked->present_days,
                        'permission_days' => $locked->permission_days,
                        'sick_days' => $locked->sick_days,
                        'absent_days' => $locked->absent_days,
                    ])
                    ->log('Rekap absensi diperbarui');

                return $locked->refresh();
            }, attempts: 3);
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23000') {
                throw ValidationException::withMessages([
                    'employee_id' => ['Rekap absensi untuk karyawan dan periode ini sudah tersedia.'],
                ]);
            }

            throw $exception;
        }
    }

    protected function parseDayCount(mixed $value, string $field, string $label, int $min, int $max): int
    {
        if ($value === null || $value === '' || filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw ValidationException::withMessages([
                $field => ["{$label} harus berupa bilangan bulat antara {$min} sampai {$max}."],
            ]);
        }

        $int = (int) $value;

        if ($int < $min || $int > $max) {
            throw ValidationException::withMessages([
                $field => ["{$label} harus bernilai antara {$min} sampai {$max}."],
            ]);
        }

        return $int;
    }
}
