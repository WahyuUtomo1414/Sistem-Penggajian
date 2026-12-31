<?php

namespace App\Filament\Pages;

use App\Enums\PayrollStatus;
use App\Services\Payroll\PayrollReportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use UnitEnum;

class PayrollReport extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationLabel = 'Laporan Penggajian';

    protected static ?string $title = 'Laporan Penggajian';

    protected static ?string $slug = 'payroll-report';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.payroll-report';

    public string $period = '';

    public string $status = 'all';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->active && $user->can('Access:PayrollReport');
    }

    public function mount(): void
    {
        $this->period = now()->startOfMonth()->toDateString();
        $this->status = 'all';
    }

    public function updatedPeriod(): void
    {
        if (! array_key_exists($this->period, $this->getPeriodOptions())) {
            $this->period = now()->startOfMonth()->toDateString();
        }
    }

    /**
     * @return array<string, string>
     */
    public function getPeriodOptions(): array
    {
        return app(PayrollReportService::class)->availablePeriodOptions();
    }

    /**
     * @return array<string, string>
     */
    public function getStatusOptions(): array
    {
        return array_merge(['all' => 'Semua Status'], PayrollStatus::options());
    }

    /**
     * @return array<string, mixed>
     */
    public function getReportData(): array
    {
        return app(PayrollReportService::class)->buildReport(
            $this->period,
            $this->status === 'all' ? null : $this->status,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printReport')
                ->label('Cetak Rekap PDF')
                ->icon('heroicon-o-printer')
                ->color('success')
                ->url(fn (): string => route('payroll.report.pdf', [
                    'period' => $this->period,
                    'status' => $this->status,
                ]))
                ->openUrlInNewTab(),
        ];
    }
}
