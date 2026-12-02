<?php

namespace App\Filament\Widgets;

use App\Enums\PayrollStatus;
use App\Filament\Resources\TransPayrollHds\TransPayrollHdResource;
use App\Models\TransPayrollHd;
use App\Support\MoneyFormatter;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class FinancePayrollHistoryTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->active && $user->isFinance();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Batch Penggajian Terbaru')
            ->query(
                TransPayrollHd::query()
                    ->with('status')
                    ->orderByDesc('period')
                    ->limit(5)
            )
            ->columns([
                TextColumn::make('code')->label('Kode Batch'),
                TextColumn::make('period')
                    ->label('Periode')
                    ->formatStateUsing(fn ($state): string => $state !== null ? $state->translatedFormat('F Y') : '—'),
                TextColumn::make('status.name')
                    ->label('Status')
                    ->badge()
                    ->color(fn (TransPayrollHd $record): string => $record->statusEnum()?->color() ?? PayrollStatus::Draft->color()),
                TextColumn::make('employee_count')
                    ->label('Karyawan')
                    ->alignCenter()
                    ->suffix(' orang'),
                TextColumn::make('total_net')
                    ->label('Total Gaji Bersih')
                    ->weight('bold')
                    ->formatStateUsing(fn ($state): string => MoneyFormatter::format($state)),
                TextColumn::make('payment_date')
                    ->label('Tanggal Bayar')
                    ->date('d/m/Y')
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('Lihat')
                    ->icon('heroicon-o-eye')
                    ->url(fn (TransPayrollHd $record): string => TransPayrollHdResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated(false);
    }
}
