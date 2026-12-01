<?php

namespace App\Filament\Resources\TransAttendances;

use App\Filament\Resources\TransAttendances\Pages\CreateTransAttendance;
use App\Filament\Resources\TransAttendances\Pages\EditTransAttendance;
use App\Filament\Resources\TransAttendances\Pages\ListTransAttendances;
use App\Filament\Resources\TransAttendances\Pages\ViewTransAttendance;
use App\Filament\Resources\TransAttendances\Schemas\TransAttendanceForm;
use App\Filament\Resources\TransAttendances\Schemas\TransAttendanceInfolist;
use App\Filament\Resources\TransAttendances\Tables\TransAttendancesTable;
use App\Models\TransAttendance;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class TransAttendanceResource extends Resource
{
    protected static ?string $model = TransAttendance::class;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Rekap Absensi';

    protected static ?string $modelLabel = 'Rekap Absensi';

    protected static ?string $pluralModelLabel = 'Rekap Absensi';

    protected static ?string $slug = 'attendance';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return TransAttendanceForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TransAttendanceInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TransAttendancesTable::configure($table);
    }

    /**
     * @return Builder<TransAttendance>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['employee', 'createdBy', 'updatedBy', 'deletedBy']);
    }

    /**
     * @return Builder<TransAttendance>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        $query = parent::getRecordRouteBindingEloquentQuery()
            ->with(['employee', 'createdBy', 'updatedBy', 'deletedBy']);

        if (auth()->user()?->can('Restore:TransAttendance')) {
            return $query->withoutGlobalScopes([SoftDeletingScope::class]);
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListTransAttendances::route('/'),
            'create' => CreateTransAttendance::route('/create'),
            'view' => ViewTransAttendance::route('/{record}'),
            'edit' => EditTransAttendance::route('/{record}/edit'),
        ];
    }
}
