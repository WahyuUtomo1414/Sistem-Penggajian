<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\RoleName;
use App\Models\MsEmployee;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Akun')
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Pengguna')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label('Alamat Email')
                        ->email()
                        ->required()
                        ->maxLength(255),
                    TextInput::make('password')
                        ->label('Kata Sandi')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->minLength(8)
                        ->helperText(fn (string $operation): string => $operation === 'edit'
                            ? 'Kosongkan jika tidak ingin mengubah kata sandi.'
                            : 'Minimal 8 karakter.'),
                    Select::make('role')
                        ->label('Peran')
                        ->options(RoleName::options())
                        ->required()
                        ->live(),
                    Select::make('employee_id')
                        ->label('Karyawan Terkait')
                        ->searchable()
                        ->preload()
                        ->nullable()
                        ->required(fn ($get): bool => $get('role') === RoleName::Employee->value)
                        ->helperText('Wajib diisi untuk peran Karyawan. Satu karyawan maksimal satu akun.')
                        ->options(function (?User $record): array {
                            return MsEmployee::query()
                                ->where(function ($query) use ($record): void {
                                    $query->whereDoesntHave('user');

                                    if ($record?->employee_id !== null) {
                                        $query->orWhereKey($record->employee_id);
                                    }
                                })
                                ->orderBy('code')
                                ->get()
                                ->mapWithKeys(fn (MsEmployee $employee): array => [
                                    $employee->id => "{$employee->code} — {$employee->name}",
                                ])
                                ->all();
                        }),
                    Toggle::make('active')
                        ->label('Status Aktif')
                        ->default(true)
                        ->helperText('Nonaktifkan akun untuk mencabut akses tanpa menghapus data histori.'),
                ]),
        ]);
    }
}
