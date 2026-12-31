<?php

namespace App\Filament\Widgets;

use App\Enums\PayrollStatus;
use App\Filament\Pages\MyPayslips;
use App\Models\TransPayrollDt;
use App\Support\MoneyFormatter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class EmployeePayslipOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->active
            && $user->isEmployee()
            && $user->employee_id !== null;
    }

    protected function getStats(): array
    {
        $employeeId = auth()->user()?->employee_id;

        $latestPaid = TransPayrollDt::query()
            ->with(['header.status'])
            ->where('employee_id', $employeeId)
            ->whereHas('header', function (Builder $query): void {
                $query->whereNull('deleted_at')
                    ->whereHas('status', function (Builder $statusQuery): void {
                        $statusQuery->where('type', PayrollStatus::TYPE)
                            ->where('code', PayrollStatus::Paid->value);
                    });
            })
            ->latestPeriod()
            ->first();

        if ($latestPaid === null) {
            return [
                Stat::make('Slip Gaji Terbaru', 'Belum tersedia')
                    ->description('Belum ada slip gaji yang sudah dibayar.')
                    ->color('gray'),
            ];
        }

        $periodLabel = $latestPaid->header->period->translatedFormat('F Y');

        return [
            Stat::make('Slip Gaji Terbaru', $periodLabel)
                ->description("No. Slip: {$latestPaid->slip_number}")
                ->color('success')
                ->url(MyPayslips::getUrl()),
            Stat::make('Gaji Bersih Diterima', MoneyFormatter::format($latestPaid->net_salary))
                ->description('Klik untuk melihat & mengunduh slip PDF')
                ->color('success')
                ->url(MyPayslips::getUrl()),
        ];
    }
}
