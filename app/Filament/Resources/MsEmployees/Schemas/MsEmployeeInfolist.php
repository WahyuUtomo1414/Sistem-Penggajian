<?php

namespace App\Filament\Resources\MsEmployees\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MsEmployeeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            ...self::profileSections(),
            self::auditSection(),
        ]);
    }

    /**
     * Data karyawan tanpa jejak audit, dipakai juga oleh halaman Data Saya.
     *
     * @return list<Section>
     */
    public static function profileSections(): array
    {
        return [
            Section::make('Identitas Karyawan')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('code')->label('Kode Karyawan'),
                    TextEntry::make('name')->label('Nama Lengkap'),
                    TextEntry::make('position.name')
                        ->label('Jabatan')
                        ->placeholder('—'),
                    IconEntry::make('active')
                        ->label('Status Aktif')
                        ->boolean(),
                ]),

            Section::make('Masa Kerja')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('joined_at')
                        ->label('Tanggal Masuk')
                        ->date('d/m/Y'),
                    TextEntry::make('resigned_at')
                        ->label('Tanggal Keluar')
                        ->date('d/m/Y')
                        ->placeholder('—'),
                ]),

            Section::make('Kontak')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('email')
                        ->label('Email Kontak')
                        ->placeholder('—'),
                    TextEntry::make('phone')
                        ->label('Nomor Telepon')
                        ->placeholder('—'),
                    TextEntry::make('address')
                        ->label('Alamat')
                        ->placeholder('—')
                        ->columnSpanFull(),
                ]),

            Section::make('Rekening Bank')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('bank_name')
                        ->label('Nama Bank')
                        ->placeholder('—'),
                    TextEntry::make('bank_account_number')
                        ->label('Nomor Rekening')
                        ->placeholder('—'),
                    TextEntry::make('bank_account_name')
                        ->label('Nama Pemilik Rekening')
                        ->placeholder('—'),
                ]),
        ];
    }

    protected static function auditSection(): Section
    {
        return Section::make('Audit Data')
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
            ]);
    }
}
