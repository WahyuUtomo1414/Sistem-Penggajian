<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\RoleName;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label('Alamat Email')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state !== null ? (RoleName::tryFrom($state)?->label() ?? $state) : '—')
                    ->color(fn (?string $state): string => match ($state) {
                        RoleName::Admin->value => 'info',
                        RoleName::Finance->value => 'warning',
                        RoleName::Employee->value => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('employee.code')
                    ->label('Karyawan Terkait')
                    ->formatStateUsing(fn ($record): string => $record->employee !== null
                        ? "{$record->employee->code} — {$record->employee->name}"
                        : '—')
                    ->placeholder('—'),
                IconColumn::make('active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Peran')
                    ->options(RoleName::options())
                    ->query(function ($query, array $data): void {
                        if (! empty($data['value'])) {
                            $query->whereHas('roles', fn ($q) => $q->where('name', $data['value']));
                        }
                    }),
                TernaryFilter::make('active')
                    ->label('Status Aktif')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
            ]);
    }
}
