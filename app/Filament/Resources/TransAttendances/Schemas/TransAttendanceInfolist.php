<?php

namespace App\Filament\Resources\TransAttendances\Schemas;

use App\Models\TransAttendance;
use App\Services\Shared\PayrollPeriodLockService;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TransAttendanceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Periode dan Karyawan')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('period')
                        ->label('Periode')
                        ->formatStateUsing(fn ($state): string => $state !== null ? $state->translatedFormat('F Y') : '—'),
                    TextEntry::make('employee.code')
                        ->label('Karyawan')
                        ->formatStateUsing(fn (TransAttendance $record): string => $record->employee !== null
                            ? "{$record->employee->code} — {$record->employee->name}"
                            : '—'),
                    TextEntry::make('lock_status')
                        ->label('Status Penguncian Payroll')
                        ->badge()
                        ->state(fn (TransAttendance $record): string => app(PayrollPeriodLockService::class)->isPeriodLocked($record->period)
                            ? 'Terkunci'
                            : 'Terbuka')
                        ->color(fn (string $state): string => $state === 'Terkunci' ? 'warning' : 'success'),
                ]),

            Section::make('Rekap Kehadiran')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextEntry::make('working_days')->label('Hari Kerja'),
                    TextEntry::make('present_days')->label('Hadir'),
                    TextEntry::make('permission_days')->label('Izin'),
                    TextEntry::make('sick_days')->label('Sakit'),
                    TextEntry::make('absent_days')->label('Alpa'),
                    TextEntry::make('notes')
                        ->label('Catatan')
                        ->placeholder('—')
                        ->columnSpanFull(),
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
