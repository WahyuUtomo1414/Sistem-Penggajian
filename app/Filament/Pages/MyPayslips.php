<?php

namespace App\Filament\Pages;

use App\Enums\PayrollStatus;
use App\Models\TransPayrollDt;
use App\Support\MoneyFormatter;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MyPayslips extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Pribadi';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Slip Gaji Saya';

    protected static ?string $title = 'Slip Gaji Saya';

    protected static ?string $slug = 'my-payslips';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.my-payslips';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if ($user === null || ! $user->active) {
            return false;
        }

        return $user->can('Access:MyPayslips') && $user->employee_id !== null;
    }

    /**
     * @return Builder<TransPayrollDt>
     */
    protected function getScopedQuery(): Builder
    {
        $employeeId = auth()->user()?->employee_id;

        if ($employeeId === null) {
            return TransPayrollDt::query()->whereRaw('1 = 0');
        }

        return TransPayrollDt::query()
            ->with(['header.status'])
            ->where('employee_id', $employeeId)
            ->whereHas('header', function (Builder $query): void {
                $query->whereNull('deleted_at')
                    ->whereHas('status', function (Builder $statusQuery): void {
                        $statusQuery->where('type', PayrollStatus::TYPE)
                            ->where('code', PayrollStatus::Paid->value);
                    });
            });
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getScopedQuery())
            ->defaultSort('header.period', 'desc')
            ->emptyStateHeading('Belum ada slip gaji yang sudah dibayar.')
            ->emptyStateDescription('Slip gaji akan muncul di sini setelah penggajian periode berjalan disahkan dan ditandai dibayar oleh Finance.')
            ->columns([
                TextColumn::make('header.period')
                    ->label('Periode')
                    ->formatStateUsing(fn ($state): string => $state !== null ? $state->translatedFormat('F Y') : '—')
                    ->sortable(),
                TextColumn::make('slip_number')
                    ->label('Nomor Slip'),
                TextColumn::make('position_name')
                    ->label('Jabatan'),
                TextColumn::make('net_salary')
                    ->label('Gaji Bersih')
                    ->weight('bold')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                TextColumn::make('header.payment_date')
                    ->label('Tanggal Pembayaran')
                    ->date('d/m/Y')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('period')
                    ->label('Periode')
                    ->options(function (): array {
                        return $this->getScopedQuery()
                            ->get()
                            ->mapWithKeys(fn (TransPayrollDt $detail): array => [
                                $detail->header->period->toDateString() => $detail->header->period->translatedFormat('F Y'),
                            ])
                            ->all();
                    })
                    ->query(function (Builder $query, array $data): void {
                        if (! empty($data['value'])) {
                            $query->whereHas('header', fn (Builder $q) => $q->whereDate('period', $data['value']));
                        }
                    }),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (TransPayrollDt $record): string => 'Rincian Slip Gaji — '.$record->header->period->translatedFormat('F Y'))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->infolist([
                        Section::make('Identitas & Kehadiran (Snapshot)')
                            ->columns(['default' => 1, 'lg' => 2])
                            ->schema([
                                TextEntry::make('slip_number')->label('Nomor Slip'),
                                TextEntry::make('employee_name')->label('Nama Karyawan'),
                                TextEntry::make('position_name')->label('Jabatan'),
                                TextEntry::make('header.payment_date')->label('Tanggal Pembayaran')->date('d/m/Y'),
                                TextEntry::make('working_days')->label('Hari Kerja')->suffix(' hari'),
                                TextEntry::make('present_days')->label('Hadir')->suffix(' hari'),
                                TextEntry::make('permission_days')->label('Izin')->suffix(' hari'),
                                TextEntry::make('sick_days')->label('Sakit')->suffix(' hari'),
                                TextEntry::make('absent_days')->label('Alpa')->suffix(' hari'),
                            ]),
                        Section::make('Pendapatan & Potongan')
                            ->columns(['default' => 1, 'lg' => 2])
                            ->schema([
                                TextEntry::make('basic_salary')->label('Gaji Pokok')->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                                TextEntry::make('position_allowance')->label('Tunjangan Jabatan')->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                                TextEntry::make('bonus')->label('Bonus')->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                                TextEntry::make('gross_salary')->label('Gaji Kotor')->weight('bold')->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                                TextEntry::make('absence_deduction')->label('Potongan Alpa')->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                                TextEntry::make('other_deduction')->label('Potongan Tambahan')->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                                TextEntry::make('total_deduction')->label('Total Potongan')->weight('bold')->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                                TextEntry::make('net_salary')->label('Gaji Bersih')->weight('bold')->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                                TextEntry::make('other_deduction_notes')->label('Alasan Potongan Tambahan')->placeholder('—')->columnSpanFull(),
                                TextEntry::make('notes')->label('Catatan Slip')->placeholder('—')->columnSpanFull(),
                            ]),
                    ]),
                Action::make('downloadPdf')
                    ->label('Unduh PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->url(fn (TransPayrollDt $record): string => route('payroll.payslip.pdf', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
