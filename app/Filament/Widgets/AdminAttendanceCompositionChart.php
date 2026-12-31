<?php

namespace App\Filament\Widgets;

use App\Models\TransAttendance;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class AdminAttendanceCompositionChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Komposisi Kehadiran';

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->active && $user->isAdmin();
    }

    public function getDescription(): string
    {
        $period = $this->getLatestRecap()?->period;

        return $period === null
            ? 'Belum ada rekap absensi.'
            : "Total hari kerja seluruh karyawan, {$period->translatedFormat('F Y')}.";
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $recap = $this->getLatestRecap();

        if ($recap === null) {
            return [];
        }

        $totals = [
            'Hadir' => (int) $recap->getAttribute('present_total'),
            'Izin' => (int) $recap->getAttribute('permission_total'),
            'Sakit' => (int) $recap->getAttribute('sick_total'),
            'Alpa' => (int) $recap->getAttribute('absent_total'),
        ];

        return [
            'labels' => array_map(
                fn (string $label, int $days): string => "{$label}: {$days} hari",
                array_keys($totals),
                $totals,
            ),
            'datasets' => [
                [
                    'data' => array_values($totals),
                    'backgroundColor' => ['#16a34a', '#2563eb', '#eda100', '#8f1d3f'],
                    'borderColor' => '#ffffff',
                    'borderWidth' => 2,
                ],
            ],
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                locale: 'id-ID',
                cutout: '62%',
                plugins: {
                    legend: { position: 'right' },
                    tooltip: {
                        callbacks: {
                            label: (item) => {
                                const total = item.dataset.data.reduce((sum, days) => sum + days, 0);
                                const percent = total > 0 ? (item.parsed / total) * 100 : 0;

                                return `${percent.toLocaleString('id-ID', { maximumFractionDigits: 1 })}% dari hari kerja`;
                            },
                        },
                    },
                },
                scales: {
                    x: { display: false },
                    y: { display: false },
                },
            }
        JS);
    }

    private function getLatestRecap(): ?TransAttendance
    {
        return once(fn (): ?TransAttendance => TransAttendance::query()
            ->select('period')
            ->selectRaw('SUM(present_days) as present_total')
            ->selectRaw('SUM(permission_days) as permission_total')
            ->selectRaw('SUM(sick_days) as sick_total')
            ->selectRaw('SUM(absent_days) as absent_total')
            ->whereDate('period', '<=', now()->startOfMonth()->toDateString())
            ->groupBy('period')
            ->orderByDesc('period')
            ->first());
    }
}
