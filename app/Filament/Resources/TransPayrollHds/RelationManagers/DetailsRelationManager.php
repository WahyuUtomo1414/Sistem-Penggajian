<?php

namespace App\Filament\Resources\TransPayrollHds\RelationManagers;

use App\Models\TransPayrollDt;
use App\Models\TransPayrollHd;
use App\Services\Payroll\UpdatePayrollDetailService;
use App\Support\MoneyFormatter;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class DetailsRelationManager extends RelationManager
{
    protected static string $relationship = 'details';

    protected static ?string $title = 'Rincian Slip Gaji Karyawan';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Snapshot Identitas & Absensi')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('employee_code')->label('Kode Karyawan'),
                    TextEntry::make('employee_name')->label('Nama Karyawan'),
                    TextEntry::make('position_name')->label('Jabatan'),
                    TextEntry::make('working_days')->label('Hari Kerja')->suffix(' hari'),
                    TextEntry::make('present_days')->label('Hadir')->suffix(' hari'),
                    TextEntry::make('permission_days')->label('Izin')->suffix(' hari'),
                    TextEntry::make('sick_days')->label('Sakit')->suffix(' hari'),
                    TextEntry::make('absent_days')->label('Alpa')->suffix(' hari'),
                ]),

            Section::make('Komponen Pendapatan & Potongan')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('basic_salary')
                        ->label('Gaji Pokok')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('position_allowance')
                        ->label('Tunjangan Jabatan')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('bonus')
                        ->label('Bonus')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('gross_salary')
                        ->label('Gaji Kotor')
                        ->weight('bold')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('absence_deduction_per_day')
                        ->label('Tarif Potongan Alpa/Hari')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('absence_deduction')
                        ->label('Potongan Alpa')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('other_deduction')
                        ->label('Potongan Tambahan')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('total_deduction')
                        ->label('Total Potongan')
                        ->weight('bold')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('net_salary')
                        ->label('Gaji Bersih')
                        ->weight('bold')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('other_deduction_notes')
                        ->label('Alasan Potongan Tambahan')
                        ->placeholder('—')
                        ->columnSpanFull(),
                    TextEntry::make('notes')
                        ->label('Catatan Slip')
                        ->placeholder('—')
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('employee_code')
            ->columns([
                TextColumn::make('employee_code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee_name')
                    ->label('Nama Karyawan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('position_name')
                    ->label('Jabatan')
                    ->sortable(),
                TextColumn::make('basic_salary')
                    ->label('Gaji Pokok')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                TextColumn::make('position_allowance')
                    ->label('Tunjangan')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                TextColumn::make('bonus')
                    ->label('Bonus')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                TextColumn::make('absence_deduction')
                    ->label('Pot. Alpa')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                TextColumn::make('other_deduction')
                    ->label('Pot. Lain')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                TextColumn::make('net_salary')
                    ->label('Gaji Bersih')
                    ->weight('bold')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
            ])
            ->recordActions([
                ViewAction::make()->label('Detail'),
                EditAction::make()
                    ->label('Ubah Komponen')
                    ->modalHeading('Ubah Komponen Slip Gaji')
                    ->visible(function (): bool {
                        /** @var TransPayrollHd $owner */
                        $owner = $this->getOwnerRecord();

                        return ! $owner->trashed()
                            && $owner->isDraft()
                            && (bool) auth()->user()?->can('updateDetail', $owner);
                    })
                    ->form([
                        Placeholder::make('employee_info')
                            ->label('Karyawan & Jabatan Snapshot')
                            ->content(fn (TransPayrollDt $record): string => "{$record->employee_code} — {$record->employee_name} ({$record->position_name})"),
                        Placeholder::make('base_info')
                            ->label('Gaji Pokok + Tunjangan / Potongan Alpa')
                            ->content(fn (TransPayrollDt $record): string => MoneyFormatter::format($record->basic_salary)
                                .' + '.MoneyFormatter::format($record->position_allowance)
                                .' | Potongan Alpa: '.MoneyFormatter::format($record->absence_deduction)),
                        TextInput::make('bonus')
                            ->label('Bonus')
                            ->prefix('Rp')
                            ->required()
                            ->default(0)
                            ->numeric()
                            ->integer()
                            ->helperText('Angka tanpa titik/koma. Contoh: 150000.')
                            ->minValue(0)
                            ->step(1)
                            ->formatStateUsing(fn ($state): string => $state !== null ? (string) MoneyFormatter::toWholeRupiahInt($state) : '0'),
                        TextInput::make('other_deduction')
                            ->label('Potongan Tambahan')
                            ->prefix('Rp')
                            ->required()
                            ->default(0)
                            ->numeric()
                            ->integer()
                            ->helperText('Angka tanpa titik/koma. Contoh: 150000.')
                            ->minValue(0)
                            ->step(1)
                            ->formatStateUsing(fn ($state): string => $state !== null ? (string) MoneyFormatter::toWholeRupiahInt($state) : '0'),
                        Textarea::make('other_deduction_notes')
                            ->label('Alasan Potongan Tambahan')
                            ->rows(2)
                            ->helperText('Wajib diisi jika Potongan Tambahan bernilai lebih dari Rp0.'),
                        Textarea::make('notes')
                            ->label('Catatan Bonus / Keterangan Slip')
                            ->rows(2),
                    ])
                    ->using(function (Model $record, array $data): Model {
                        /** @var TransPayrollHd $owner */
                        $owner = $this->getOwnerRecord();
                        /** @var TransPayrollDt $record */
                        try {
                            $updated = app(UpdatePayrollDetailService::class)->execute($owner, $record, $data);
                            $this->dispatch('refreshPayrollHeader');

                            return $updated;
                        } catch (ValidationException $exception) {
                            $messages = collect($exception->errors())->flatten()->implode(' ');

                            Notification::make()
                                ->danger()
                                ->title('Validasi komponen gagal')
                                ->body($messages)
                                ->send();

                            throw new Halt;
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('Gagal memperbarui komponen')
                                ->body($exception->getMessage())
                                ->send();

                            throw new Halt;
                        }
                    })
                    ->successNotificationTitle('Komponen slip gaji berhasil diperbarui.'),
                Action::make('downloadPdf')
                    ->label('Unduh Slip')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn (TransPayrollDt $record): bool => (bool) auth()->user()?->can('download', $record))
                    ->url(fn (TransPayrollDt $record): string => route('payroll.payslip.pdf', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
