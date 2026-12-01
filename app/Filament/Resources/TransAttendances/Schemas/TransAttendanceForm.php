<?php

namespace App\Filament\Resources\TransAttendances\Schemas;

use App\Models\MsEmployee;
use App\Models\TransAttendance;
use Carbon\Carbon;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TransAttendanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Periode dan Karyawan')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    Select::make('period')
                        ->label('Periode Bulan')
                        ->required()
                        ->searchable()
                        ->options(fn (?TransAttendance $record): array => self::periodOptions($record))
                        ->default(fn (): string => now()->startOfMonth()->toDateString())
                        ->disabled(fn (string $operation): bool => $operation === 'edit')
                        ->dehydrated(fn (string $operation): bool => $operation === 'create')
                        ->helperText('Periode selalu disimpan sebagai tanggal 1 bulan bersangkutan.'),
                    Select::make('employee_id')
                        ->label('Karyawan')
                        ->required()
                        ->searchable()
                        ->preload()
                        ->disabled(fn (string $operation): bool => $operation === 'edit')
                        ->dehydrated(fn (string $operation): bool => $operation === 'create')
                        ->options(function (?TransAttendance $record): array {
                            $options = MsEmployee::query()
                                ->where('active', true)
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (MsEmployee $employee): array => [
                                    $employee->id => "{$employee->code} — {$employee->name}",
                                ])
                                ->all();

                            if ($record?->employee_id !== null && ! array_key_exists($record->employee_id, $options)) {
                                $current = MsEmployee::withTrashed()->find($record->employee_id);

                                if ($current !== null) {
                                    $options[$current->id] = "{$current->code} — {$current->name}";
                                }
                            }

                            return $options;
                        }),
                ]),

            Section::make('Rekap Kehadiran')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('working_days')
                        ->label('Hari Kerja')
                        ->required()
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(31)
                        ->step(1)
                        ->live(),
                    Placeholder::make('days_summary')
                        ->label('Ringkasan Total Hari Diinput')
                        ->content(function ($get): string {
                            $working = (int) ($get('working_days') ?? 0);
                            $total = (int) ($get('present_days') ?? 0)
                                + (int) ($get('permission_days') ?? 0)
                                + (int) ($get('sick_days') ?? 0)
                                + (int) ($get('absent_days') ?? 0);

                            return "{$total} / {$working} hari (jumlah hadir + izin + sakit + alpa harus sama dengan hari kerja).";
                        }),
                    TextInput::make('present_days')
                        ->label('Hadir')
                        ->required()
                        ->default(0)
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(31)
                        ->step(1)
                        ->live(),
                    TextInput::make('permission_days')
                        ->label('Izin')
                        ->required()
                        ->default(0)
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(31)
                        ->step(1)
                        ->live(),
                    TextInput::make('sick_days')
                        ->label('Sakit')
                        ->required()
                        ->default(0)
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(31)
                        ->step(1)
                        ->live(),
                    TextInput::make('absent_days')
                        ->label('Alpa')
                        ->required()
                        ->default(0)
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(31)
                        ->step(1)
                        ->live(),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public static function periodOptions(?TransAttendance $record = null): array
    {
        $options = [];
        $cursor = now()->startOfMonth()->subMonths(12);
        $end = now()->startOfMonth()->addMonths(6);

        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $options[$key] = $cursor->translatedFormat('F Y');
            $cursor = $cursor->copy()->addMonth();
        }

        if ($record?->period !== null) {
            $recordKey = Carbon::instance($record->period)->startOfMonth()->toDateString();
            $options[$recordKey] = Carbon::instance($record->period)->translatedFormat('F Y');
        }

        krsort($options);

        return $options;
    }
}
