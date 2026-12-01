<?php

namespace App\Filament\Resources\MsEmployees\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class MsEmployeesTable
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
                    ->label('Nama Karyawan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('position.name')
                    ->label('Jabatan')
                    ->sortable(),
                TextColumn::make('joined_at')
                    ->label('Tanggal Masuk')
                    ->date('d/m/Y')
                    ->sortable(),
                IconColumn::make('active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('Telepon')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('bank_account_number')
                    ->label('No. Rekening')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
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
                SelectFilter::make('position_id')
                    ->label('Jabatan')
                    ->relationship('position', 'name'),
                TernaryFilter::make('active')
                    ->label('Status Aktif')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
                TrashedFilter::make()
                    ->label('Data Terhapus')
                    ->visible(fn (): bool => (bool) (auth()->user()?->can('Delete:MsEmployee') || auth()->user()?->can('Restore:MsEmployee'))),
            ])
            ->recordActions([
                ViewAction::make()->label('Lihat'),
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus'),
                RestoreAction::make()->label('Pulihkan'),
            ]);
    }
}
