<?php

namespace App\Filament\Widgets;

use App\Models\MsPosition;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

class AdminEmployeesByPositionChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected ?string $heading = 'Karyawan per Jabatan';

    protected ?string $description = 'Karyawan aktif, maksimal 8 jabatan terbanyak.';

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
        $positions = MsPosition::query()
            ->whereHas('employees', fn (Builder $query): Builder => $query->where('active', true))
            ->withCount(['employees' => fn (Builder $query): Builder => $query->where('active', true)])
            ->orderByDesc('employees_count')
            ->orderBy('name')
            ->limit(8)
            ->get();

        return [
            'labels' => $positions->pluck('name')->all(),
            'datasets' => [
                [
                    'label' => 'Karyawan aktif',
                    'data' => $positions->map(fn (MsPosition $position): int => (int) $position->getAttribute('employees_count'))->all(),
                    'backgroundColor' => '#8f1d3f',
                    'borderWidth' => 0,
                    'borderRadius' => 4,
                    'maxBarThickness' => 28,
                ],
            ],
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                indexAxis: 'y',
                aspectRatio: 1,
                locale: 'id-ID',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (item) => `${item.formattedValue} orang`,
                        },
                    },
                },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 } },
                    y: {
                        grid: { display: false },
                        ticks: {
                            callback: function (value) {
                                const label = this.getLabelForValue(value);

                                return label.length > 22 ? `${label.slice(0, 21)}…` : label;
                            },
                        },
                    },
                },
            }
        JS);
    }
}
