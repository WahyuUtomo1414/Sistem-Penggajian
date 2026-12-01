<?php

namespace App\Filament\Resources\MsPositions\Schemas;

use App\Support\MoneyFormatter;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsPositionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Jabatan')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('code')->label('Kode Jabatan'),
                    TextEntry::make('name')->label('Nama Jabatan'),
                    IconEntry::make('active')
                        ->label('Status Aktif')
                        ->boolean(),
                    TextEntry::make('description')
                        ->label('Keterangan')
                        ->placeholder('—')
                        ->columnSpanFull(),
                ]),

            Section::make('Standar Penggajian')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('basic_salary')
                        ->label('Gaji Pokok')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('position_allowance')
                        ->label('Tunjangan Jabatan')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('absence_deduction_per_day')
                        ->label('Potongan Alpa per Hari')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                ]),

            Section::make('Audit Data')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('createdBy.name')
                        ->label('Dibuat Oleh')
                        ->placeholder('—'),
                    TextEntry::make('created_at')
                        ->label('Waktu Dibuat')
                        ->dateTime('d/m/Y H:i')
                        ->placeholder('—'),
                    TextEntry::make('updatedBy.name')
                        ->label('Diubah Oleh')
                        ->placeholder('—'),
                    TextEntry::make('updated_at')
                        ->label('Waktu Diubah')
                        ->dateTime('d/m/Y H:i')
                        ->placeholder('—'),
                    TextEntry::make('deletedBy.name')
                        ->label('Dihapus Oleh')
                        ->placeholder('—'),
                    TextEntry::make('deleted_at')
                        ->label('Waktu Dihapus')
                        ->dateTime('d/m/Y H:i')
                        ->placeholder('—'),
                ]),
        ]);
    }
}
