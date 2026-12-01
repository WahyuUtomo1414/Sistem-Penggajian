<?php

namespace App\Filament\Resources\TransPayrollHds\Schemas;

use App\Enums\PayrollStatus;
use App\Models\TransPayrollHd;
use App\Support\MoneyFormatter;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TransPayrollHdInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Periode')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('code')->label('Kode Batch'),
                    TextEntry::make('period')
                        ->label('Periode')
                        ->formatStateUsing(fn ($state): string => $state !== null ? $state->translatedFormat('F Y') : '—'),
                    TextEntry::make('status.name')
                        ->label('Status')
                        ->badge()
                        ->color(fn (TransPayrollHd $record): string => $record->statusEnum()?->color() ?? PayrollStatus::Draft->color()),
                    TextEntry::make('notes')
                        ->label('Catatan Batch')
                        ->placeholder('—')
                        ->columnSpanFull(),
                ]),

            Section::make('Ringkasan Gaji')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('employee_count')
                        ->label('Jumlah Karyawan')
                        ->suffix(' orang'),
                    TextEntry::make('total_gross')
                        ->label('Total Gaji Kotor')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('total_deduction')
                        ->label('Total Potongan')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                    TextEntry::make('total_net')
                        ->label('Total Gaji Bersih')
                        ->weight('bold')
                        ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                ]),

            Section::make('Pengesahan dan Pembayaran')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('approvedBy.name')
                        ->label('Disahkan Oleh')
                        ->placeholder('—'),
                    TextEntry::make('approved_at')
                        ->label('Waktu Pengesahan')
                        ->dateTime('d/m/Y H:i')
                        ->placeholder('—'),
                    TextEntry::make('paidBy.name')
                        ->label('Dicatat Dibayar Oleh')
                        ->placeholder('—'),
                    TextEntry::make('paid_at')
                        ->label('Waktu Pencatatan Bayar')
                        ->dateTime('d/m/Y H:i')
                        ->placeholder('—'),
                    TextEntry::make('payment_date')
                        ->label('Tanggal Pembayaran Aktual')
                        ->date('d/m/Y')
                        ->placeholder('—'),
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
