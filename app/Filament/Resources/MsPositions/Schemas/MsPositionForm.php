<?php

namespace App\Filament\Resources\MsPositions\Schemas;

use App\Support\MoneyFormatter;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsPositionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Jabatan')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('code')
                        ->label('Kode Jabatan')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Otomatis saat disimpan'),
                    TextInput::make('name')
                        ->label('Nama Jabatan')
                        ->required()
                        ->maxLength(128),
                    Toggle::make('active')
                        ->label('Aktif')
                        ->default(true),
                    Textarea::make('description')
                        ->label('Keterangan')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),

            Section::make('Standar Penggajian')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('basic_salary')
                        ->label('Gaji Pokok')
                        ->prefix('Rp')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->step(1)
                        ->formatStateUsing(fn ($state): ?string => $state !== null ? (string) MoneyFormatter::toWholeRupiahInt($state) : null)
                        ->helperText('Masukkan nominal Rupiah bulat nonnegatif.'),
                    TextInput::make('position_allowance')
                        ->label('Tunjangan Jabatan')
                        ->prefix('Rp')
                        ->required()
                        ->default(0)
                        ->numeric()
                        ->minValue(0)
                        ->step(1)
                        ->formatStateUsing(fn ($state): ?string => $state !== null ? (string) MoneyFormatter::toWholeRupiahInt($state) : '0')
                        ->helperText('Masukkan nominal Rupiah bulat nonnegatif.'),
                    TextInput::make('absence_deduction_per_day')
                        ->label('Potongan Alpa per Hari')
                        ->prefix('Rp')
                        ->required()
                        ->default(0)
                        ->numeric()
                        ->minValue(0)
                        ->step(1)
                        ->formatStateUsing(fn ($state): ?string => $state !== null ? (string) MoneyFormatter::toWholeRupiahInt($state) : '0')
                        ->helperText('Tarif potongan untuk setiap hari alpa.'),
                ]),
        ]);
    }
}
