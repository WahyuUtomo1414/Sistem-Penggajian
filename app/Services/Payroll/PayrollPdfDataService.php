<?php

namespace App\Services\Payroll;

use App\Enums\PayrollStatus;
use App\Models\TransPayrollDt;
use App\Support\MoneyFormatter;
use Illuminate\Support\Str;

class PayrollPdfDataService
{
    /**
     * @return array<string, mixed>
     */
    public function buildPayslipData(TransPayrollDt $detail): array
    {
        $detail->loadMissing(['header.status']);
        $header = $detail->header;
        $statusEnum = $header?->statusEnum() ?? PayrollStatus::Draft;

        $statusBanner = match ($statusEnum) {
            PayrollStatus::Draft => 'DRAFT — Belum Disahkan',
            PayrollStatus::Approved => 'Disahkan — Belum Dicatat Dibayar',
            PayrollStatus::Paid => 'Dibayar',
        };

        $slipNumber = $detail->slip_number;
        $sanitizedSlug = Str::of($slipNumber)
            ->replace(['/', '\\', ' '], '-')
            ->replaceMatches('/[^A-Za-z0-9\-_]/', '')
            ->toString();

        return [
            'filename' => "slip-gaji-{$sanitizedSlug}.pdf",
            'app_name' => (string) config('app.name', 'Sistem Penggajian'),
            'slip_number' => $slipNumber,
            'batch_code' => $header?->code ?? '—',
            'period_label' => $header?->period?->translatedFormat('F Y') ?? '—',
            'status_code' => $statusEnum->value,
            'status_label' => $statusEnum->label(),
            'status_banner' => $statusBanner,
            'is_final' => $statusEnum === PayrollStatus::Paid,
            'payment_date_label' => $header?->payment_date?->translatedFormat('d F Y') ?? '—',
            'employee_code' => $detail->employee_code,
            'employee_name' => $detail->employee_name,
            'position_name' => $detail->position_name,
            'working_days' => (int) $detail->working_days,
            'present_days' => (int) $detail->present_days,
            'permission_days' => (int) $detail->permission_days,
            'sick_days' => (int) $detail->sick_days,
            'absent_days' => (int) $detail->absent_days,
            'basic_salary' => MoneyFormatter::format($detail->basic_salary),
            'position_allowance' => MoneyFormatter::format($detail->position_allowance),
            'bonus' => MoneyFormatter::format($detail->bonus),
            'gross_salary' => MoneyFormatter::format($detail->gross_salary),
            'absence_deduction_per_day' => MoneyFormatter::format($detail->absence_deduction_per_day),
            'absence_deduction' => MoneyFormatter::format($detail->absence_deduction),
            'other_deduction' => MoneyFormatter::format($detail->other_deduction),
            'other_deduction_notes' => $detail->other_deduction_notes,
            'total_deduction' => MoneyFormatter::format($detail->total_deduction),
            'net_salary' => MoneyFormatter::format($detail->net_salary),
            'notes' => $detail->notes,
            'printed_at' => now()->translatedFormat('d F Y H:i'),
        ];
    }
}
