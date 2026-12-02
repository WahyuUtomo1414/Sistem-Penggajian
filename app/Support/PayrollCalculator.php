<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class PayrollCalculator
{
    /**
     * Calculate payroll components using exact integer Rupiah arithmetic (no floats).
     *
     * @return array{
     *     basic_salary: string,
     *     position_allowance: string,
     *     bonus: string,
     *     absence_deduction_per_day: string,
     *     absence_deduction: string,
     *     other_deduction: string,
     *     gross_salary: string,
     *     total_deduction: string,
     *     net_salary: string
     * }
     */
    public static function calculate(
        int|string $basicSalary,
        int|string $positionAllowance,
        int|string $bonus,
        int $absentDays,
        int|string $absenceDeductionPerDay,
        int|string $otherDeduction,
    ): array {
        if ($absentDays < 0 || $absentDays > 31) {
            throw ValidationException::withMessages([
                'absent_days' => ['Hari Alpa harus bernilai antara 0 sampai 31.'],
            ]);
        }

        $basicCanonical = MoneyFormatter::normalizeCanonicalRupiah($basicSalary, 'basic_salary', 'Gaji Pokok');
        $allowanceCanonical = MoneyFormatter::normalizeCanonicalRupiah($positionAllowance, 'position_allowance', 'Tunjangan Jabatan');
        $bonusCanonical = MoneyFormatter::normalizeCanonicalRupiah($bonus, 'bonus', 'Bonus');
        $deductionRateCanonical = MoneyFormatter::normalizeCanonicalRupiah($absenceDeductionPerDay, 'absence_deduction_per_day', 'Potongan Alpa per Hari');
        $otherDeductionCanonical = MoneyFormatter::normalizeCanonicalRupiah($otherDeduction, 'other_deduction', 'Potongan Tambahan');

        $basicInt = MoneyFormatter::toWholeRupiahInt($basicCanonical);
        $allowanceInt = MoneyFormatter::toWholeRupiahInt($allowanceCanonical);
        $bonusInt = MoneyFormatter::toWholeRupiahInt($bonusCanonical);
        $deductionRateInt = MoneyFormatter::toWholeRupiahInt($deductionRateCanonical);
        $otherDeductionInt = MoneyFormatter::toWholeRupiahInt($otherDeductionCanonical);

        $absenceDeductionInt = $absentDays * $deductionRateInt;
        $grossInt = $basicInt + $allowanceInt + $bonusInt;
        $totalDeductionInt = $absenceDeductionInt + $otherDeductionInt;
        $netInt = $grossInt - $totalDeductionInt;

        if ($netInt < 0) {
            throw ValidationException::withMessages([
                'other_deduction' => [
                    'Total potongan melebihi gaji kotor sehingga gaji bersih menjadi negatif. Periksa kembali nominal potongan.',
                ],
            ]);
        }

        return [
            'basic_salary' => $basicCanonical,
            'position_allowance' => $allowanceCanonical,
            'bonus' => $bonusCanonical,
            'absence_deduction_per_day' => $deductionRateCanonical,
            'absence_deduction' => MoneyFormatter::fromWholeRupiahInt($absenceDeductionInt),
            'other_deduction' => $otherDeductionCanonical,
            'gross_salary' => MoneyFormatter::fromWholeRupiahInt($grossInt),
            'total_deduction' => MoneyFormatter::fromWholeRupiahInt($totalDeductionInt),
            'net_salary' => MoneyFormatter::fromWholeRupiahInt($netInt),
        ];
    }
}
