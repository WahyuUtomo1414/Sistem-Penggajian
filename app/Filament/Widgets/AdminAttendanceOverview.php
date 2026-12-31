<?php

namespace App\Filament\Widgets;

use App\Models\MsEmployee;
use App\Models\MsPosition;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class AdminAttendanceOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->active && $user->isAdmin();
    }

    protected function getStats(): array
    {
        $currentPeriod = now()->startOfMonth();
        $periodLabel = $currentPeriod->translatedFormat('F Y');

        $activeEmployees = MsEmployee::query()->where('active', true)->count();
        $activePositions = MsPosition::query()->where('active', true)->count();
        $expectedEmployees = MsEmployee::query()
            ->where('active', true)
            ->employedDuring($currentPeriod);
        $expectedCount = (clone $expectedEmployees)->count();
        $recordedCount = (clone $expectedEmployees)
            ->whereHas('attendances', fn (Builder $query) => $query->whereDate('period', $currentPeriod->toDateString()))
            ->count();
        $isComplete = $expectedCount > 0 && $recordedCount === $expectedCount;

        return [
            Stat::make('Karyawan Aktif', "{$activeEmployees} orang")
                ->description('Master karyawan aktif saat ini')
                ->color('success'),
            Stat::make('Jabatan Aktif', "{$activePositions} jabatan")
                ->description('Master jabatan tersedia')
                ->color('info'),
            Stat::make("Rekap Absensi ({$periodLabel})", "{$recordedCount} / {$expectedCount}")
                ->description($isComplete
                    ? 'Seluruh rekap bulan berjalan lengkap'
                    : 'Masih ada karyawan yang belum direkap')
                ->color($isComplete ? 'success' : 'warning'),
        ];
    }
}
