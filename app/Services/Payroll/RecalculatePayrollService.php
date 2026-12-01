<?php

namespace App\Services\Payroll;

use App\Models\TransAttendance;
use App\Models\TransPayrollDt;
use App\Models\TransPayrollHd;
use App\Services\Shared\PayrollPeriodLockService;
use App\Support\PayrollCalculator;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class RecalculatePayrollService
{
    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
        protected PayrollRosterResolver $rosterResolver,
    ) {}

    /**
     * @return array{
     *     payroll: TransPayrollHd,
     *     added: list<string>,
     *     removed: list<string>,
     *     updated: int,
     *     partial: list<string>
     * }
     */
    public function execute(TransPayrollHd $header): array
    {
        Gate::authorize('recalculate', $header);

        return DB::transaction(function () use ($header): array {
            $this->periodLockService->lockPeriod($header->period);

            $lockedHeader = TransPayrollHd::query()
                ->with('status')
                ->whereKey($header->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedHeader === null || ! $lockedHeader->isDraft()) {
                throw new DomainException('Hitung ulang hanya diperbolehkan pada batch penggajian berstatus Draft.');
            }

            $resolved = $this->rosterResolver->resolveForPeriod($lockedHeader->period, requireCompleteAttendance: true);
            $eligible = $resolved['eligible'];
            $attendances = $resolved['attendances'];
            $partialNames = $resolved['partial']
                ->map(fn ($employee): string => "{$employee->code} — {$employee->name}")
                ->values()
                ->all();

            $existingDetails = TransPayrollDt::withTrashed()
                ->where('payroll_hd_id', $lockedHeader->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('employee_id');

            $eligibleIds = $eligible->pluck('id')->all();
            $added = [];
            $removed = [];
            $updated = 0;

            foreach ($existingDetails as $employeeId => $detail) {
                if (! in_array($employeeId, $eligibleIds, true)) {
                    $removed[] = "{$detail->employee_code} — {$detail->employee_name}";
                    $detail->forceDelete();
                }
            }

            foreach ($eligible as $employee) {
                /** @var TransAttendance $attendance */
                $attendance = $attendances->get($employee->id);
                $position = $employee->position;
                /** @var TransPayrollDt|null $existing */
                $existing = $existingDetails->get($employee->id);

                $bonus = $existing !== null ? $existing->bonus : '0.000000';
                $otherDeduction = $existing !== null ? $existing->other_deduction : '0.000000';
                $otherDeductionNotes = $existing?->other_deduction_notes;
                $notes = $existing?->notes;

                $calculated = PayrollCalculator::calculate(
                    basicSalary: $position->basic_salary,
                    positionAllowance: $position->position_allowance,
                    bonus: $bonus,
                    absentDays: (int) $attendance->absent_days,
                    absenceDeductionPerDay: $position->absence_deduction_per_day,
                    otherDeduction: $otherDeduction,
                );

                $attributes = [
                    'attendance_id' => $attendance->id,
                    'employee_code' => $employee->code,
                    'employee_name' => $employee->name,
                    'position_name' => $position->name,
                    'working_days' => $attendance->working_days,
                    'present_days' => $attendance->present_days,
                    'permission_days' => $attendance->permission_days,
                    'sick_days' => $attendance->sick_days,
                    'absent_days' => $attendance->absent_days,
                    'basic_salary' => $calculated['basic_salary'],
                    'position_allowance' => $calculated['position_allowance'],
                    'bonus' => $calculated['bonus'],
                    'absence_deduction_per_day' => $calculated['absence_deduction_per_day'],
                    'absence_deduction' => $calculated['absence_deduction'],
                    'other_deduction' => $calculated['other_deduction'],
                    'other_deduction_notes' => $otherDeductionNotes,
                    'gross_salary' => $calculated['gross_salary'],
                    'total_deduction' => $calculated['total_deduction'],
                    'net_salary' => $calculated['net_salary'],
                    'notes' => $notes,
                ];

                if ($existing !== null) {
                    if ($existing->trashed()) {
                        $existing->restore();
                    }

                    $existing->update($attributes);
                    $updated++;
                } else {
                    TransPayrollDt::query()->create(array_merge($attributes, [
                        'payroll_hd_id' => $lockedHeader->id,
                        'employee_id' => $employee->id,
                    ]));
                    $added[] = "{$employee->code} — {$employee->name}";
                }
            }

            $lockedHeader = $this->rosterResolver->recomputeHeaderTotals($lockedHeader);

            activity('payroll')
                ->causedBy(Auth::user())
                ->performedOn($lockedHeader)
                ->withProperties([
                    'code' => $lockedHeader->code,
                    'period' => $lockedHeader->period->toDateString(),
                    'employee_count' => $lockedHeader->employee_count,
                    'total_net' => $lockedHeader->total_net,
                    'added' => $added,
                    'removed' => $removed,
                    'updated' => $updated,
                ])
                ->log('Batch penggajian draft dihitung ulang');

            return [
                'payroll' => $lockedHeader->load(['status', 'details']),
                'added' => $added,
                'removed' => $removed,
                'updated' => $updated,
                'partial' => $partialNames,
            ];
        });
    }
}
