<?php

namespace App\Services\Payroll;

use App\Models\TransPayrollDt;
use App\Models\TransPayrollHd;
use App\Services\Shared\PayrollPeriodLockService;
use App\Support\MoneyFormatter;
use App\Support\PayrollCalculator;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UpdatePayrollDetailService
{
    public function __construct(
        protected PayrollPeriodLockService $periodLockService,
        protected PayrollRosterResolver $rosterResolver,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(TransPayrollHd $header, TransPayrollDt $detail, array $data): TransPayrollDt
    {
        Gate::authorize('updateDetail', $header);

        $bonus = MoneyFormatter::normalizeWholeRupiah($data['bonus'] ?? '0', 'bonus', 'Bonus');
        $otherDeduction = MoneyFormatter::normalizeWholeRupiah($data['other_deduction'] ?? '0', 'other_deduction', 'Potongan Tambahan');
        $otherDeductionNotes = isset($data['other_deduction_notes']) && trim((string) $data['other_deduction_notes']) !== ''
            ? trim((string) $data['other_deduction_notes'])
            : null;
        $notes = isset($data['notes']) && trim((string) $data['notes']) !== ''
            ? trim((string) $data['notes'])
            : null;

        if (MoneyFormatter::toWholeRupiahInt($otherDeduction) > 0 && $otherDeductionNotes === null) {
            throw ValidationException::withMessages([
                'other_deduction_notes' => ['Alasan potongan tambahan wajib diisi jika nominal potongan lebih dari Rp0.'],
            ]);
        }

        return DB::transaction(function () use ($header, $detail, $bonus, $otherDeduction, $otherDeductionNotes, $notes): TransPayrollDt {
            $this->periodLockService->lockPeriod($header->period);

            $lockedHeader = TransPayrollHd::query()
                ->with('status')
                ->whereKey($header->getKey())
                ->lockForUpdate()
                ->first();

            if ($lockedHeader === null || ! $lockedHeader->isDraft()) {
                throw new DomainException('Komponen slip gaji hanya dapat diubah ketika batch masih berstatus Draft.');
            }

            $lockedDetail = TransPayrollDt::query()
                ->whereKey($detail->getKey())
                ->where('payroll_hd_id', $lockedHeader->id)
                ->lockForUpdate()
                ->first();

            if ($lockedDetail === null) {
                throw new DomainException('Rincian slip gaji tidak ditemukan pada batch penggajian ini.');
            }

            $calculated = PayrollCalculator::calculate(
                basicSalary: $lockedDetail->basic_salary,
                positionAllowance: $lockedDetail->position_allowance,
                bonus: $bonus,
                absentDays: (int) $lockedDetail->absent_days,
                absenceDeductionPerDay: $lockedDetail->absence_deduction_per_day,
                otherDeduction: $otherDeduction,
            );

            $lockedDetail->update([
                'bonus' => $calculated['bonus'],
                'other_deduction' => $calculated['other_deduction'],
                'other_deduction_notes' => $otherDeductionNotes,
                'notes' => $notes,
                'gross_salary' => $calculated['gross_salary'],
                'total_deduction' => $calculated['total_deduction'],
                'net_salary' => $calculated['net_salary'],
            ]);

            $this->rosterResolver->recomputeHeaderTotals($lockedHeader);

            activity('payroll')
                ->causedBy(Auth::user())
                ->performedOn($lockedHeader)
                ->withProperties([
                    'code' => $lockedHeader->code,
                    'detail_id' => $lockedDetail->id,
                    'employee_code' => $lockedDetail->employee_code,
                    'bonus' => $lockedDetail->bonus,
                    'other_deduction' => $lockedDetail->other_deduction,
                    'net_salary' => $lockedDetail->net_salary,
                ])
                ->log('Komponen slip gaji karyawan diperbarui');

            return $lockedDetail->refresh();
        }, attempts: 3);
    }
}
