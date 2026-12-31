<?php

namespace App\Filament\Widgets;

use App\Enums\PayrollStatus;
use App\Models\TransPayrollDt;
use App\Support\MoneyFormatter;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Database\Eloquent\Builder;

class EmployeeSalaryTrendChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Gaji Bersih per Periode';

    protected ?string $description = 'Gaji bersih dari 6 slip terakhir yang sudah dibayar.';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->active
            && $user->isEmployee()
            && $user->employee_id !== null;
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $payslips = TransPayrollDt::query()
            ->with('header')
            ->where('employee_id', auth()->user()?->employee_id)
            ->whereHas('header', function (Builder $query): void {
                $query->whereNull('deleted_at')
                    ->whereHas('status', function (Builder $statusQuery): void {
                        $statusQuery->where('type', PayrollStatus::TYPE)
                            ->where('code', PayrollStatus::Paid->value);
                    });
            })
            ->latestPeriod()
            ->limit(6)
            ->get()
            ->reverse()
            ->values();

        return [
            'labels' => $payslips->map(fn (TransPayrollDt $payslip): string => $payslip->header->period->translatedFormat('M Y'))->all(),
            'datasets' => [
                [
                    'label' => 'Gaji Bersih',
                    'data' => $payslips->map(fn (TransPayrollDt $payslip): int => MoneyFormatter::toWholeRupiahInt($payslip->net_salary))->all(),
                    'backgroundColor' => '#8f1d3f',
                    'borderWidth' => 0,
                    'borderRadius' => 4,
                    'maxBarThickness' => 56,
                ],
            ],
        ];
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                locale: 'id-ID',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (item) => `Rp${item.formattedValue}`,
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        ticks: { callback: (value) => `Rp${value.toLocaleString('id-ID')}` },
                    },
                },
            }
        JS);
    }
}
