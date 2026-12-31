<?php

namespace App\Services\Payroll;

use App\Models\MsEmployee;
use App\Models\TransAttendance;
use App\Models\TransPayrollDt;
use App\Models\TransPayrollHd;
use App\Support\MoneyFormatter;
use App\Support\PayrollCalculator;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class PayrollRosterResolver
{
    /**
     * Resolve eligible full-period employees, partial-period employees, and attendances (with row locks).
     *
     * @return array{
     *     eligible: Collection<int, MsEmployee>,
     *     partial: Collection<int, MsEmployee>,
     *     attendances: Collection<int, TransAttendance>
     * }
     */
    public function resolveForPeriod(CarbonInterface $period, bool $requireCompleteAttendance = true): array
    {
        $periodStart = $period->copy()->startOfMonth()->startOfDay();
        $periodEnd = $period->copy()->endOfMonth()->startOfDay();

        $activeEmployees = MsEmployee::query()
            ->with(['position' => fn ($query) => $query->lockForUpdate()])
            ->where('active', true)
            ->whereHas('position', fn ($query) => $query->where('active', true))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $eligible = collect();
        $partial = collect();

        foreach ($activeEmployees as $employee) {
            if ($employee->position === null || ! $employee->position->active) {
                continue;
            }

            $joinedAt = $employee->joined_at->copy()->startOfDay();
            $resignedAt = $employee->resigned_at?->copy()->startOfDay();

            $workedFullPeriod = $joinedAt->lte($periodStart)
                && ($resignedAt === null || $resignedAt->gte($periodEnd));

            if ($workedFullPeriod) {
                $eligible->push($employee);

                continue;
            }

            $overlapsPeriod = $joinedAt->lte($periodEnd)
                && ($resignedAt === null || $resignedAt->gte($periodStart));

            if ($overlapsPeriod) {
                $partial->push($employee);
            }
        }

        if ($eligible->isEmpty()) {
            $periodLabel = $periodStart->translatedFormat('F Y');
            $partialHint = $partial->isNotEmpty()
                ? ' Karyawan dengan masa kerja sebagian periode belum didukung (prorata): '.$partial->map(fn (MsEmployee $e): string => "{$e->code} — {$e->name}")->implode(', ').'.'
                : '';

            throw new DomainException("Tidak ada karyawan aktif yang memenuhi kriteria gaji penuh untuk periode {$periodLabel}.{$partialHint}");
        }

        $employeeIds = $eligible->pluck('id')->all();

        $attendances = TransAttendance::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('period', $periodStart->toDateString())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('employee_id');

        if ($requireCompleteAttendance) {
            $missing = $eligible->filter(fn (MsEmployee $employee): bool => ! $attendances->has($employee->id));

            if ($missing->isNotEmpty()) {
                $periodLabel = $periodStart->translatedFormat('F Y');
                $missingList = $missing
                    ->map(fn (MsEmployee $e): string => "{$e->code} — {$e->name}")
                    ->implode(', ');

                throw new DomainException("Rekap absensi {$periodLabel} belum tersedia untuk: {$missingList}.");
            }
        }

        return [
            'eligible' => $eligible,
            'partial' => $partial,
            'attendances' => $attendances,
        ];
    }

    /**
     * Compare current draft details against latest master & attendance sources column-by-column.
     *
     * @param  Collection<int, MsEmployee>  $eligible
     * @param  Collection<int, TransAttendance>  $attendances
     * @return list<string>
     */
    public function detectSourceDifferences(
        TransPayrollHd $header,
        Collection $eligible,
        Collection $attendances,
    ): array {
        $differences = [];
        $details = $header->details()->orderBy('id')->lockForUpdate()->get()->keyBy('employee_id');
        $eligibleById = $eligible->keyBy('id');

        foreach ($eligibleById as $employeeId => $employee) {
            if (! $details->has($employeeId)) {
                $differences[] = "Karyawan baru masuk roster: {$employee->code} — {$employee->name}";

                continue;
            }

            /** @var TransPayrollDt $detail */
            $detail = $details->get($employeeId);
            /** @var TransAttendance|null $attendance */
            $attendance = $attendances->get($employeeId);

            if ($attendance === null) {
                $differences[] = "Rekap absensi tidak ditemukan untuk {$employee->code} — {$employee->name}";

                continue;
            }

            $position = $employee->position;

            $checks = [
                (int) $detail->attendance_id !== (int) $attendance->id,
                $detail->employee_code !== $employee->code,
                $detail->employee_name !== $employee->name,
                $detail->position_name !== ($position?->name ?? ''),
                (int) $detail->working_days !== (int) $attendance->working_days,
                (int) $detail->present_days !== (int) $attendance->present_days,
                (int) $detail->permission_days !== (int) $attendance->permission_days,
                (int) $detail->sick_days !== (int) $attendance->sick_days,
                (int) $detail->absent_days !== (int) $attendance->absent_days,
                MoneyFormatter::toWholeRupiahInt($detail->basic_salary) !== MoneyFormatter::toWholeRupiahInt($position?->basic_salary ?? '0'),
                MoneyFormatter::toWholeRupiahInt($detail->position_allowance) !== MoneyFormatter::toWholeRupiahInt($position?->position_allowance ?? '0'),
                MoneyFormatter::toWholeRupiahInt($detail->absence_deduction_per_day) !== MoneyFormatter::toWholeRupiahInt($position?->absence_deduction_per_day ?? '0'),
            ];

            if (in_array(true, $checks, true)) {
                $differences[] = "Data master atau absensi berubah untuk {$employee->code} — {$employee->name}";
            }
        }

        foreach ($details as $employeeId => $detail) {
            if (! $eligibleById->has($employeeId)) {
                $differences[] = "Karyawan keluar dari roster: {$detail->employee_code} — {$detail->employee_name}";
            }
        }

        return $differences;
    }

    /**
     * Calculate one employee and name them when the amounts cannot be processed.
     *
     * @return array<string, string>
     */
    public function calculateForEmployee(
        MsEmployee $employee,
        TransAttendance $attendance,
        string $bonus = '0.000000',
        string $otherDeduction = '0.000000',
    ): array {
        try {
            return PayrollCalculator::calculate(
                basicSalary: $employee->position->basic_salary,
                positionAllowance: $employee->position->position_allowance,
                bonus: $bonus,
                absentDays: (int) $attendance->absent_days,
                absenceDeductionPerDay: $employee->position->absence_deduction_per_day,
                otherDeduction: $otherDeduction,
            );
        } catch (ValidationException $exception) {
            $messages = collect($exception->errors())->flatten()->implode(' ');

            throw new DomainException("{$employee->code} — {$employee->name}: {$messages}", previous: $exception);
        }
    }

    public function recomputeHeaderTotals(TransPayrollHd $header): TransPayrollHd
    {
        $details = $header->details()->get();

        $header->update([
            'employee_count' => $details->count(),
            'total_gross' => MoneyFormatter::sumCanonical($details->pluck('gross_salary')),
            'total_deduction' => MoneyFormatter::sumCanonical($details->pluck('total_deduction')),
            'total_net' => MoneyFormatter::sumCanonical($details->pluck('net_salary')),
        ]);

        return $header->refresh();
    }
}
