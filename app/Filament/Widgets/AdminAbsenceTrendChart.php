<?php

namespace App\Filament\Widgets;

use App\Models\TransAttendance;
use Carbon\CarbonInterface;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class AdminAbsenceTrendChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Ketidakhadiran per Bulan';

    protected ?string $description = 'Total hari izin, sakit, dan alpa, 6 bulan terakhir.';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->active && $user->isAdmin();
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $currentPeriod = now()->startOfMonth();

        $rows = TransAttendance::query()
            ->select('period')
            ->selectRaw('SUM(permission_days) as permission_total')
            ->selectRaw('SUM(sick_days) as sick_total')
            ->selectRaw('SUM(absent_days) as absent_total')
            ->whereDate('period', '>=', $currentPeriod->copy()->subMonths(5)->toDateString())
            ->whereDate('period', '<=', $currentPeriod->toDateString())
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->keyBy(fn (TransAttendance $row): string => $row->period->format('Y-m'));

        if ($rows->isEmpty()) {
            return [];
        }

        // Bulan tanpa rekap di tengah rentang tetap tampil sebagai celah agar jarak waktunya benar.
        $periods = collect($rows->first()->period->monthsUntil($rows->last()->period)->toArray());

        $series = [
            ['label' => 'Izin', 'column' => 'permission_total', 'color' => '#2563eb', 'point' => 'circle'],
            ['label' => 'Sakit', 'column' => 'sick_total', 'color' => '#eda100', 'point' => 'triangle'],
            ['label' => 'Alpa', 'column' => 'absent_total', 'color' => '#8f1d3f', 'point' => 'rect'],
        ];

        return [
            'labels' => $periods->map(fn (CarbonInterface $period): string => $period->translatedFormat('M Y'))->all(),
            'datasets' => array_map(fn (array $item): array => [
                'label' => $item['label'],
                'data' => $periods->map(function (CarbonInterface $period) use ($rows, $item): ?int {
                    $total = $rows->get($period->format('Y-m'))?->getAttribute($item['column']);

                    return $total === null ? null : (int) $total;
                })->all(),
                'borderColor' => $item['color'],
                'backgroundColor' => $item['color'],
                'borderWidth' => 2,
                'pointStyle' => $item['point'],
                'pointRadius' => 5,
                'pointHoverRadius' => 7,
                'fill' => false,
                'tension' => 0,
            ], $series),
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                locale: 'id-ID',
                aspectRatio: window.innerWidth < 640 ? 1.2 : 2,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { labels: { usePointStyle: true, boxWidth: 8, boxHeight: 8, padding: 16 } },
                    tooltip: {
                        usePointStyle: true,
                        callbacks: {
                            label: (item) => `${item.dataset.label}: ${item.formattedValue} hari`,
                        },
                    },
                },
                scales: {
                    x: { offset: true, grid: { display: false } },
                    y: { beginAtZero: true, grace: 1, ticks: { precision: 0 } },
                },
            }
        JS);
    }
}
