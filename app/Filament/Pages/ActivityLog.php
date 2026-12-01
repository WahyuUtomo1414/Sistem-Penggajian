<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

class ActivityLog extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Riwayat Aktivitas';

    protected static ?string $title = 'Riwayat Aktivitas';

    protected static ?string $slug = 'activity-logs';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.activity-log';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null
            && $user->active
            && $user->can('Access:ActivityLog')
            && ($user->isAdmin() || $user->isFinance());
    }

    /**
     * @return list<string>
     */
    protected function allowedLogNames(): array
    {
        $user = auth()->user();

        if ($user?->isAdmin()) {
            return ['master', 'attendance', 'user'];
        }

        if ($user?->isFinance()) {
            return ['payroll'];
        }

        return [];
    }

    /**
     * @return Builder<Activity>
     */
    protected function getScopedQuery(): Builder
    {
        $allowed = $this->allowedLogNames();

        if ($allowed === []) {
            return Activity::query()->whereRaw('1 = 0');
        }

        return Activity::query()
            ->with('causer')
            ->whereIn('log_name', $allowed);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getScopedQuery())
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable(),
                TextColumn::make('log_name')
                    ->label('Modul')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'master' => 'Master Data',
                        'attendance' => 'Absensi',
                        'user' => 'Pengguna',
                        'payroll' => 'Penggajian',
                        default => $state ?? '—',
                    }),
                TextColumn::make('description')
                    ->label('Aktivitas')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('causer.name')
                    ->label('Pelaku')
                    ->placeholder('Sistem'),
                TextColumn::make('properties')
                    ->label('Ringkasan Detail')
                    ->formatStateUsing(function ($state): string {
                        if (is_array($state)) {
                            $items = $state;
                        } elseif (is_object($state) && method_exists($state, 'toArray')) {
                            $items = $state->toArray();
                        } else {
                            return '—';
                        }

                        $parts = [];

                        foreach ($items as $key => $value) {
                            if (in_array((string) $key, ['password', 'token', 'remember_token'], true)) {
                                continue;
                            }

                            if (is_array($value)) {
                                $value = implode(', ', array_map('strval', $value));
                            } elseif (is_bool($value)) {
                                $value = $value ? 'ya' : 'tidak';
                            }

                            if ($value !== null && $value !== '') {
                                $parts[] = "{$key}: {$value}";
                            }
                        }

                        return $parts !== [] ? implode(' | ', $parts) : '—';
                    })
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('log_name')
                    ->label('Modul')
                    ->options(function (): array {
                        $labels = [
                            'master' => 'Master Data',
                            'attendance' => 'Absensi',
                            'user' => 'Pengguna',
                            'payroll' => 'Penggajian',
                        ];

                        return collect($this->allowedLogNames())
                            ->mapWithKeys(fn (string $name): array => [$name => $labels[$name] ?? $name])
                            ->all();
                    }),
            ]);
    }
}
