<?php

namespace App\Filament\Widgets;

use App\Models\TransAttendance;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class AdminAbsenceTrendChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Ketidakhadiran per Bulan';

    protected ?string $description = 'Total hari izin, sakit, dan alpa, 6 bulan terakhir.';

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->active && $user->isAdmin();
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $periods = TransAttendance::query()
            ->select('period')
            ->selectRaw('SUM(permission_days) as permission_total')
            ->selectRaw('SUM(sick_days) as sick_total')
            ->selectRaw('SUM(absent_days) as absent_total')
            ->whereDate('period', '<=', now()->startOfMonth()->toDateString())
            ->groupBy('period')
            ->orderByDesc('period')
            ->limit(6)
            ->get()
            ->reverse()
            ->values();

        $series = [
            ['label' => 'Izin', 'column' => 'permission_total', 'color' => '#2563eb'],
            ['label' => 'Sakit', 'column' => 'sick_total', 'color' => '#eda100'],
            ['label' => 'Alpa', 'column' => 'absent_total', 'color' => '#dc2626'],
        ];

        return [
            'labels' => $periods->map(fn (TransAttendance $row): string => $row->period->translatedFormat('M Y'))->all(),
            'datasets' => array_map(fn (array $item): array => [
                'label' => $item['label'],
                'data' => $periods->map(fn (TransAttendance $row): int => (int) $row->getAttribute($item['column']))->all(),
                'backgroundColor' => $item['color'],
                'borderWidth' => 0,
                'borderRadius' => 4,
                'maxBarThickness' => 28,
            ], $series),
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                locale: 'id-ID',
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: (item) => `${item.dataset.label}: ${item.formattedValue} hari`,
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            }
        JS);
    }
}
