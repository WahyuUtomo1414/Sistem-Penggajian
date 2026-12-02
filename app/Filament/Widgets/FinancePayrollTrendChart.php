<?php

namespace App\Filament\Widgets;

use App\Models\TransPayrollHd;
use App\Support\MoneyFormatter;
use Filament\Widgets\ChartWidget;

class FinancePayrollTrendChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Tren Penggajian per Periode';

    protected ?string $description = 'Perbandingan total gaji kotor dan gaji bersih pada 6 periode terakhir.';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->active && $user->isFinance();
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $batches = TransPayrollHd::query()
            ->orderByDesc('period')
            ->limit(6)
            ->get()
            ->reverse()
            ->values();

        return [
            'labels' => $batches->map(fn (TransPayrollHd $batch): string => $batch->period->translatedFormat('M Y'))->all(),
            'datasets' => [
                [
                    'label' => 'Gaji Kotor (Rp)',
                    'data' => $batches->map(fn (TransPayrollHd $batch): int => MoneyFormatter::toWholeRupiahInt($batch->total_gross))->all(),
                    'backgroundColor' => 'rgba(156, 163, 175, 0.7)',
                    'borderColor' => '#6b7280',
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Gaji Bersih (Rp)',
                    'data' => $batches->map(fn (TransPayrollHd $batch): int => MoneyFormatter::toWholeRupiahInt($batch->total_net))->all(),
                    'backgroundColor' => 'rgba(220, 38, 38, 0.85)',
                    'borderColor' => '#dc2626',
                    'borderRadius' => 6,
                ],
            ],
        ];
    }
}
