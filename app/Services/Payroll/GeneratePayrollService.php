<?php

namespace App\Services\Payroll;

use App\Enums\PayrollStatus;
use App\Models\MsStatus;
use App\Models\TransAttendance;
use App\Models\TransPayrollDt;
use App\Models\TransPayrollHd;
use App\Services\Shared\GenerateCodeService;
use App\Services\Shared\PayrollPeriodLockService;
use App\Support\PayrollCalculator;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class GeneratePayrollService
{
    /**
     * @var list<string>
     */
    public array $lastPartialEmployees = [];

    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
        protected GenerateCodeService $codeService,
        protected PayrollRosterResolver $rosterResolver,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): TransPayrollHd
    {
        Gate::authorize('generate', TransPayrollHd::class);

        $this->lastPartialEmployees = [];

        if (empty($data['period'])) {
            throw ValidationException::withMessages([
                'period' => ['Periode penggajian wajib dipilih.'],
            ]);
        }

        $period = $this->periodLockService->normalizePeriod($data['period']);
        $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
            ? trim((string) $data['notes'])
            : null;

        try {
            return DB::transaction(function () use ($period, $notes): TransPayrollHd {
                $this->periodLockService->lockPeriod($period);

                $existing = TransPayrollHd::withTrashed()
                    ->whereDate('period', $period->toDateString())
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    if ($existing->trashed()) {
                        throw new DomainException(
                            'Batch penggajian untuk periode ini berada di Data Terhapus. Pulihkan draft lama melalui filter Data Terhapus.'
                        );
                    }

                    throw ValidationException::withMessages([
                        'period' => ['Batch penggajian untuk periode ini sudah tersedia.'],
                    ]);
                }

                $resolved = $this->rosterResolver->resolveForPeriod($period, requireCompleteAttendance: true);
                $eligible = $resolved['eligible'];
                $attendances = $resolved['attendances'];

                $this->lastPartialEmployees = $resolved['partial']
                    ->map(fn ($employee): string => "{$employee->code} — {$employee->name}")
                    ->values()
                    ->all();

                $draftStatus = MsStatus::findPayrollStatus(PayrollStatus::Draft);
                $code = $this->codeService->generatePayrollCode($period);

                $header = TransPayrollHd::query()->create([
                    'code' => $code,
                    'period' => $period->toDateString(),
                    'status_id' => $draftStatus->id,
                    'employee_count' => 0,
                    'total_gross' => '0.000000',
                    'total_deduction' => '0.000000',
                    'total_net' => '0.000000',
                    'notes' => $notes,
                ]);

                foreach ($eligible as $employee) {
                    /** @var TransAttendance $attendance */
                    $attendance = $attendances->get($employee->id);
                    $position = $employee->position;

                    $calculated = PayrollCalculator::calculate(
                        basicSalary: $position->basic_salary,
                        positionAllowance: $position->position_allowance,
                        bonus: '0.000000',
                        absentDays: (int) $attendance->absent_days,
                        absenceDeductionPerDay: $position->absence_deduction_per_day,
                        otherDeduction: '0.000000',
                    );

                    TransPayrollDt::query()->create([
                        'payroll_hd_id' => $header->id,
                        'employee_id' => $employee->id,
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
                        'other_deduction_notes' => null,
                        'gross_salary' => $calculated['gross_salary'],
                        'total_deduction' => $calculated['total_deduction'],
                        'net_salary' => $calculated['net_salary'],
                        'notes' => null,
                    ]);
                }

                $header = $this->rosterResolver->recomputeHeaderTotals($header);

                activity('payroll')
                    ->causedBy(Auth::user())
                    ->performedOn($header)
                    ->withProperties([
                        'code' => $header->code,
                        'period' => $header->period->toDateString(),
                        'employee_count' => $header->employee_count,
                        'total_net' => $header->total_net,
                        'partial_employees' => $this->lastPartialEmployees,
                    ])
                    ->log('Batch penggajian draft berhasil dibuat');

                return $header->load(['status', 'details']);
            });
        } catch (QueryException $exception) {
            if (($exception->errorInfo[0] ?? null) === '23000') {
                throw ValidationException::withMessages([
                    'period' => ['Batch penggajian untuk periode ini sudah tersedia.'],
                ]);
            }

            throw $exception;
        }
    }
}
