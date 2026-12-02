<?php

namespace App\Filament\Widgets;

use App\Enums\PayrollStatus;
use App\Models\TransPayrollHd;
use App\Support\MoneyFormatter;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FinancePayrollOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->active && $user->isFinance();
    }

    protected function getStats(): array
    {
        $currentPeriod = now()->startOfMonth();
        $batch = TransPayrollHd::query()
            ->with('status')
            ->whereDate('period', $currentPeriod->toDateString())
            ->first()
            ?? TransPayrollHd::query()->with('status')->orderByDesc('period')->first();

        if ($batch === null) {
            return [
                Stat::make('Batch Penggajian', 'Belum ada')
                    ->description('Belum ada batch penggajian yang dibuat')
                    ->color('gray'),
            ];
        }

        $periodLabel = $batch->period->translatedFormat('F Y');
        $statusEnum = $batch->statusEnum() ?? PayrollStatus::Draft;

        return [
            Stat::make("Status Batch ({$periodLabel})", $statusEnum->label())
                ->description("Kode: {$batch->code}")
                ->color($statusEnum->color()),
            Stat::make('Jumlah Karyawan Digaji', "{$batch->employee_count} orang")
                ->description("Periode {$periodLabel}")
                ->color('info'),
            Stat::make('Total Gaji Bersih', MoneyFormatter::format($batch->total_net))
                ->description($statusEnum === PayrollStatus::Paid ? 'Sudah dicatat dibayar' : 'Belum dicatat dibayar')
                ->color($statusEnum === PayrollStatus::Paid ? 'success' : 'warning'),
        ];
    }
}
