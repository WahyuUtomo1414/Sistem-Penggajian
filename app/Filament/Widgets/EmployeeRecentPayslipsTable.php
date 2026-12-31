<?php

namespace App\Filament\Widgets;

use App\Enums\PayrollStatus;
use App\Models\TransPayrollDt;
use App\Support\MoneyFormatter;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class EmployeeRecentPayslipsTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->active
            && $user->isEmployee()
            && $user->employee_id !== null;
    }

    public function table(Table $table): Table
    {
        $employeeId = auth()->user()?->employee_id;

        return $table
            ->heading('Riwayat Slip Gaji Terbaru')
            ->query(
                TransPayrollDt::query()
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
                    ->limit(5)
            )
            ->emptyStateHeading('Belum ada slip gaji yang sudah dibayar.')
            ->columns([
                TextColumn::make('header.period')
                    ->label('Periode')
                    ->formatStateUsing(fn ($state): string => $state !== null ? $state->translatedFormat('F Y') : '—'),
                TextColumn::make('slip_number')->label('Nomor Slip'),
                TextColumn::make('position_name')->label('Jabatan'),
                TextColumn::make('net_salary')
                    ->label('Gaji Bersih')
                    ->weight('bold')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                TextColumn::make('header.payment_date')
                    ->label('Tanggal Bayar')
                    ->date('d/m/Y')
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('downloadPdf')
                    ->label('Unduh PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->url(fn (TransPayrollDt $record): string => route('payroll.payslip.pdf', $record))
                    ->openUrlInNewTab(),
            ])
            ->paginated(false);
    }
}
