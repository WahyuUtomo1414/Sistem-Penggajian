<?php

namespace App\Filament\Widgets;

use App\Models\MsEmployee;
use App\Models\MsPosition;
use App\Models\TransAttendance;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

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
        $attendanceCount = TransAttendance::query()
            ->whereDate('period', $currentPeriod->toDateString())
            ->count();

        return [
            Stat::make('Karyawan Aktif', "{$activeEmployees} orang")
                ->description('Master karyawan aktif saat ini')
                ->color('success'),
            Stat::make('Jabatan Aktif', "{$activePositions} jabatan")
                ->description('Master jabatan tersedia')
                ->color('info'),
            Stat::make("Rekap Absensi ({$periodLabel})", "{$attendanceCount} / {$activeEmployees}")
                ->description($attendanceCount >= $activeEmployees && $activeEmployees > 0
                    ? 'Seluruh rekap bulan berjalan lengkap'
                    : 'Masih ada karyawan yang belum direkap')
                ->color($attendanceCount >= $activeEmployees && $activeEmployees > 0 ? 'success' : 'warning'),
        ];
    }
}
