<?php

namespace App\Filament\Resources\TransAttendances\Tables;

use App\Models\TransAttendance;
use App\Services\Attendance\DeleteAttendanceService;
use App\Services\Attendance\RestoreAttendanceService;
use App\Services\Shared\PayrollPeriodLockService;
use Carbon\Carbon;
use DomainException;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class TransAttendancesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('period', 'desc')
            ->columns([
                TextColumn::make('period')
                    ->label('Periode')
                    ->formatStateUsing(fn ($state): string => $state !== null ? $state->translatedFormat('F Y') : '—')
                    ->sortable(),
                TextColumn::make('employee.code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee.name')
                    ->label('Nama Karyawan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('present_days')
                    ->label('Hadir')
                    ->alignCenter(),
                TextColumn::make('permission_days')
                    ->label('Izin')
                    ->alignCenter(),
                TextColumn::make('sick_days')
                    ->label('Sakit')
                    ->alignCenter(),
                TextColumn::make('absent_days')
                    ->label('Alpa')
                    ->alignCenter(),
                TextColumn::make('working_days')
                    ->label('Hari Kerja')
                    ->alignCenter(),
                TextColumn::make('lock_status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (TransAttendance $record): string => app(PayrollPeriodLockService::class)->isPeriodLocked($record->period)
                        ? 'Terkunci'
                        : 'Terbuka')
                    ->color(fn (string $state): string => $state === 'Terkunci' ? 'warning' : 'success'),
                TextColumn::make('createdBy.name')
                    ->label('Dibuat Oleh')
                    ->placeholder('—')
                    ->description(fn ($record): ?string => $record->created_at?->format('d/m/Y H:i')),
                TextColumn::make('updatedBy.name')
                    ->label('Diubah Oleh')
                    ->placeholder('—')
                    ->description(fn ($record): ?string => $record->updated_at?->format('d/m/Y H:i'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deletedBy.name')
                    ->label('Dihapus Oleh')
                    ->placeholder('—')
                    ->description(fn ($record): ?string => $record->deleted_at?->format('d/m/Y H:i'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('period')
                    ->label('Periode')
                    ->default(fn (): string => now()->startOfMonth()->toDateString())
                    ->options(function (): array {
                        $options = TransAttendance::withTrashed()
                            ->select('period')
                            ->distinct()
                            ->orderByDesc('period')
                            ->get()
                            ->mapWithKeys(fn (TransAttendance $row): array => [
                                $row->period->toDateString() => $row->period->translatedFormat('F Y'),
                            ])
                            ->all();

                        $currentKey = now()->startOfMonth()->toDateString();

                        if (! array_key_exists($currentKey, $options)) {
                            $options[$currentKey] = Carbon::parse($currentKey)->translatedFormat('F Y');
                            krsort($options);
                        }

                        return $options;
                    })
                    ->query(function ($query, array $data): void {
                        if (! empty($data['value'])) {
                            $query->whereDate('period', $data['value']);
                        }
                    }),
                SelectFilter::make('employee_id')
                    ->label('Karyawan')
                    ->relationship('employee', 'name')
                    ->searchable()
                    ->preload(),
                TrashedFilter::make()
                    ->label('Data Terhapus')
                    ->visible(fn (): bool => (bool) (auth()->user()?->can('Delete:TransAttendance') || auth()->user()?->can('Restore:TransAttendance'))),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat'),
                EditAction::make()->label('Ubah'),
                DeleteAction::make()
                    ->label('Hapus')
                    ->using(function (TransAttendance $record): bool {
                        try {
                            app(DeleteAttendanceService::class)->execute($record);

                            return true;
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('Gagal menghapus rekap absensi')
                                ->body($exception->getMessage())
                                ->send();

                            return false;
                        }
                    }),
                RestoreAction::make()
                    ->label('Pulihkan')
                    ->using(function (TransAttendance $record): bool {
                        try {
                            app(RestoreAttendanceService::class)->execute($record);

                            return true;
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('Gagal memulihkan rekap absensi')
                                ->body($exception->getMessage())
                                ->send();

                            return false;
                        }
                    }),
            ]);
    }
}
