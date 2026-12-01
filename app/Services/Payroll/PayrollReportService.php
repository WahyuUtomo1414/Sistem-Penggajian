<?php

namespace App\Services\Payroll;

use App\Enums\PayrollStatus;
use App\Models\TransPayrollDt;
use App\Models\TransPayrollHd;
use App\Support\MoneyFormatter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PayrollReportService
{
    /**
     * @return array{
     *     period: string,
     *     period_label: string,
     *     status_code: ?string,
     *     status_heading: string,
     *     batch_code: ?string,
     *     batch_status_label: ?string,
     *     rows: Collection<int, TransPayrollDt>,
     *     employee_count: int,
     *     total_gross: string,
     *     total_deduction: string,
     *     total_net: string,
     *     app_name: string,
     *     printed_at: string
     * }
     */
    public function buildReport(?string $period, ?string $statusCode = null): array
    {
        $normalizedPeriod = ! empty($period)
            ? Carbon::parse($period)->startOfMonth()->toDateString()
            : now()->startOfMonth()->toDateString();

        $periodCarbon = Carbon::parse($normalizedPeriod);
        $validStatus = $statusCode !== null && $statusCode !== '' && $statusCode !== 'all'
            ? PayrollStatus::tryFrom($statusCode)
            : null;

        $header = TransPayrollHd::query()
            ->with('status')
            ->whereDate('period', $normalizedPeriod)
            ->when($validStatus !== null, function (Builder $query) use ($validStatus): void {
                $query->whereHas('status', fn (Builder $q) => $q->where('type', PayrollStatus::TYPE)->where('code', $validStatus->value));
            })
            ->first();

        /** @var Collection<int, TransPayrollDt> $rows */
        $rows = $header !== null
            ? TransPayrollDt::query()
                ->with(['header.status'])
                ->where('payroll_hd_id', $header->id)
                ->orderBy('employee_code')
                ->get()
            : collect();

        $actualStatusEnum = $header?->statusEnum();
        $statusHeading = match ($actualStatusEnum ?? $validStatus) {
            PayrollStatus::Paid => 'Dibayar (Pengeluaran Aktual)',
            PayrollStatus::Approved => 'Disahkan (Belum Dicatat Dibayar)',
            PayrollStatus::Draft => 'Draft (Rencana — Belum Disahkan)',
            null => 'Semua Status',
        };

        return [
            'period' => $normalizedPeriod,
            'period_label' => $periodCarbon->translatedFormat('F Y'),
            'status_code' => $validStatus?->value,
            'status_heading' => $statusHeading,
            'batch_code' => $header?->code,
            'batch_status_label' => $actualStatusEnum?->label(),
            'rows' => $rows,
            'employee_count' => $rows->count(),
            'total_gross' => MoneyFormatter::sumCanonical($rows->pluck('gross_salary')),
            'total_deduction' => MoneyFormatter::sumCanonical($rows->pluck('total_deduction')),
            'total_net' => MoneyFormatter::sumCanonical($rows->pluck('net_salary')),
            'app_name' => (string) config('app.name', 'Sistem Penggajian'),
            'printed_at' => now()->translatedFormat('d F Y H:i'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function availablePeriodOptions(): array
    {
        $options = TransPayrollHd::query()
            ->select('period')
            ->distinct()
            ->orderByDesc('period')
            ->get()
            ->mapWithKeys(fn (TransPayrollHd $row): array => [
                $row->period->toDateString() => $row->period->translatedFormat('F Y'),
            ])
            ->all();

        $current = now()->startOfMonth()->toDateString();

        if (! array_key_exists($current, $options)) {
            $options[$current] = Carbon::parse($current)->translatedFormat('F Y');
            krsort($options);
        }

        return $options;
    }
}
