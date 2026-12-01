<?php

namespace App\Filament\Resources\TransPayrollHds\Tables;

use App\Enums\PayrollStatus;
use App\Models\TransPayrollHd;
use App\Services\Payroll\RestorePayrollService;
use App\Support\MoneyFormatter;
use DomainException;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class TransPayrollHdsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('period', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode Batch')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('period')
                    ->label('Periode')
                    ->formatStateUsing(fn ($state): string => $state !== null ? $state->translatedFormat('F Y') : '—')
                    ->sortable(),
                TextColumn::make('status.name')
                    ->label('Status')
                    ->badge()
                    ->color(fn (TransPayrollHd $record): string => $record->statusEnum()?->color() ?? PayrollStatus::Draft->color()),
                TextColumn::make('employee_count')
                    ->label('Karyawan')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('total_gross')
                    ->label('Gaji Kotor')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                TextColumn::make('total_deduction')
                    ->label('Potongan')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                TextColumn::make('total_net')
                    ->label('Gaji Bersih')
                    ->weight('bold')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                TextColumn::make('approved_at')
                    ->label('Disahkan')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('payment_date')
                    ->label('Tgl Bayar')
                    ->date('d/m/Y')
                    ->placeholder('—'),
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
                SelectFilter::make('status_code')
                    ->label('Status')
                    ->options(PayrollStatus::options())
                    ->query(function ($query, array $data): void {
                        if (! empty($data['value'])) {
                            $query->whereHas('status', fn ($q) => $q->where('type', PayrollStatus::TYPE)->where('code', $data['value']));
                        }
                    }),
                TrashedFilter::make()
                    ->label('Draft Terhapus')
                    ->visible(fn (): bool => (bool) (auth()->user()?->can('Delete:TransPayrollHd') || auth()->user()?->can('Restore:TransPayrollHd'))),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat'),
                RestoreAction::make()
                    ->label('Pulihkan')
                    ->visible(fn (TransPayrollHd $record): bool => $record->trashed() && $record->isDraft() && (bool) auth()->user()?->can('restore', $record))
                    ->using(function (TransPayrollHd $record): bool {
                        try {
                            $result = app(RestorePayrollService::class)->execute($record);

                            if ($result['needs_recalculate']) {
                                Notification::make()
                                    ->warning()
                                    ->title('Draft dipulihkan — perlu hitung ulang')
                                    ->body('Data sumber berubah sejak draft dihapus. Jalankan Hitung Ulang sebelum mengesahkan.')
                                    ->send();
                            }

                            return true;
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->danger()
                                ->title('Gagal memulihkan draft')
                                ->body($exception->getMessage())
                                ->send();

                            return false;
                        }
                    }),
            ]);
    }
}
