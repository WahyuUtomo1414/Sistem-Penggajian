<?php

namespace App\Filament\Resources\MsPositions\Tables;

use App\Support\MoneyFormatter;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class MsPositionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Jabatan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('basic_salary')
                    ->label('Gaji Pokok')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state))
                    ->sortable(),
                TextColumn::make('position_allowance')
                    ->label('Tunjangan')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state))
                    ->sortable(),
                TextColumn::make('absence_deduction_per_day')
                    ->label('Tarif Alpa/Hari')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state))
                    ->sortable(),
                IconColumn::make('active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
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
                TernaryFilter::make('active')
                    ->label('Status Aktif')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
                TrashedFilter::make()
                    ->label('Data Terhapus')
                    ->visible(fn (): bool => (bool) (auth()->user()?->can('Delete:MsPosition') || auth()->user()?->can('Restore:MsPosition'))),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat'),
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
                RestoreAction::make()->label('Pulihkan'),
            ]);
    }
}
