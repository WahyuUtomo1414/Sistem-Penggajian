<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\TransAttendances\TransAttendanceResource;
use App\Models\MsEmployee;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class AdminMissingAttendanceTable extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->active && $user->isAdmin();
    }

    public function table(Table $table): Table
    {
        $currentPeriod = now()->startOfMonth();
        $periodLabel = $currentPeriod->translatedFormat('F Y');

        return $table
            ->heading("Karyawan Belum Direkap Absensinya ({$periodLabel})")
            ->description('Karyawan aktif yang bekerja pada bulan berjalan dan belum memiliki rekap absensi.')
            ->query(
                MsEmployee::query()
                    ->with('position')
                    ->where('active', true)
                    ->employedDuring($currentPeriod)
                    ->whereDoesntHave('attendances', function (Builder $query) use ($currentPeriod): void {
                        $query->whereDate('period', $currentPeriod->toDateString());
                    })
                    ->orderBy('code')
            )
            ->emptyStateHeading("Seluruh karyawan aktif sudah direkap untuk {$periodLabel}.")
            ->emptyStateDescription('Data kehadiran bulan berjalan lengkap dan siap diproses Finance.')
            ->columns([
                TextColumn::make('code')->label('Kode'),
                TextColumn::make('name')->label('Nama Karyawan'),
                TextColumn::make('position.name')->label('Jabatan')->placeholder('—'),
                TextColumn::make('joined_at')->label('Tanggal Masuk')->date('d/m/Y'),
            ])
            ->headerActions([
                Action::make('openAttendance')
                    ->label('Buka Rekap Absensi')
                    ->icon('heroicon-o-calendar-days')
                    ->url(TransAttendanceResource::getUrl('index')),
            ])
            ->paginated([5, 10]);
    }
}
