<?php

namespace App\Filament\Resources\TransPayrollHds\Schemas;

use App\Filament\Resources\TransAttendances\Schemas\TransAttendanceForm;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TransPayrollHdForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Generate Batch Penggajian')
                ->description('Sistem akan menyusun satu batch draft untuk seluruh karyawan aktif dengan masa kerja penuh pada bulan terpilih. Proses dibatalkan seluruhnya jika ada rekap absensi yang belum lengkap.')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    Select::make('period')
                        ->label('Periode Bulan')
                        ->required()
                        ->searchable()
                        ->options(fn (): array => TransAttendanceForm::periodOptions())
                        ->default(fn (): string => now()->startOfMonth()->toDateString())
                        ->helperText('Satu bulan hanya dapat memiliki satu batch penggajian.'),
                    Placeholder::make('rules_note')
                        ->label('Ketentuan Roster')
                        ->content('Karyawan aktif, jabatan aktif, masuk ≤ awal bulan, dan belum keluar sebelum akhir bulan. Karyawan masa kerja sebagian periode tidak otomatis digaji penuh.'),
                    Textarea::make('notes')
                        ->label('Catatan Batch')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }
}
