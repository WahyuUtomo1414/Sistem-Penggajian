<?php

namespace App\Filament\Resources\MsEmployees\Schemas;

use App\Models\MsEmployee;
use App\Models\MsPosition;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsEmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas Karyawan')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('code')
                        ->label('Kode Karyawan')
                        ->disabled()
                        ->dehydrated(false)
                        ->placeholder('Otomatis saat disimpan'),
                    TextInput::make('name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(128),
                    Select::make('position_id')
                        ->label('Jabatan')
                        ->required()
                        ->searchable()
                        ->preload()
                        ->options(function (?MsEmployee $record): array {
                            $options = MsPosition::query()
                                ->where('active', true)
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (MsPosition $position): array => [
                                    $position->id => "{$position->code} — {$position->name}",
                                ])
                                ->all();

                            if ($record?->position_id !== null && ! array_key_exists($record->position_id, $options)) {
                                $current = MsPosition::withTrashed()->find($record->position_id);

                                if ($current !== null) {
                                    $options[$current->id] = "{$current->code} — {$current->name} (Nonaktif)";
                                }
                            }

                            return $options;
                        }),
                    Toggle::make('active')
                        ->label('Aktif')
                        ->default(true),
                ]),

            Section::make('Masa Kerja')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    DatePicker::make('joined_at')
                        ->label('Tanggal Masuk')
                        ->required()
                        ->native(false)
                        ->displayFormat('d/m/Y'),
                    DatePicker::make('resigned_at')
                        ->label('Tanggal Keluar')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->afterOrEqual('joined_at'),
                ]),

            Section::make('Kontak')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('email')
                        ->label('Email Kontak')
                        ->email()
                        ->maxLength(128),
                    TextInput::make('phone')
                        ->label('Nomor Telepon')
                        ->maxLength(30),
                    Textarea::make('address')
                        ->label('Alamat')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),

            Section::make('Rekening Bank')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('bank_name')
                        ->label('Nama Bank')
                        ->maxLength(100),
                    TextInput::make('bank_account_number')
                        ->label('Nomor Rekening')
                        ->maxLength(50),
                    TextInput::make('bank_account_name')
                        ->label('Nama Pemilik Rekening')
                        ->maxLength(128),
                ]),
        ]);
    }
}
