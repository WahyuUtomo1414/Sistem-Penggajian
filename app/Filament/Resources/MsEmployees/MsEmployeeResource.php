<?php

namespace App\Filament\Resources\MsEmployees;

use App\Filament\Resources\MsEmployees\Pages\CreateMsEmployee;
use App\Filament\Resources\MsEmployees\Pages\EditMsEmployee;
use App\Filament\Resources\MsEmployees\Pages\ListMsEmployees;
use App\Filament\Resources\MsEmployees\Pages\ViewMsEmployee;
use App\Filament\Resources\MsEmployees\Schemas\MsEmployeeForm;
use App\Filament\Resources\MsEmployees\Schemas\MsEmployeeInfolist;
use App\Filament\Resources\MsEmployees\Tables\MsEmployeesTable;
use App\Models\MsEmployee;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class MsEmployeeResource extends Resource
{
    protected static ?string $model = MsEmployee::class;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'Karyawan';

    protected static ?string $modelLabel = 'Karyawan';

    protected static ?string $pluralModelLabel = 'Karyawan';

    protected static ?string $slug = 'employees';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return MsEmployeeForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MsEmployeeInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MsEmployeesTable::configure($table);
    }

    /**
     * @return Builder<MsEmployee>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['position', 'createdBy', 'updatedBy', 'deletedBy']);
    }

    /**
     * @return Builder<MsEmployee>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        $query = parent::getRecordRouteBindingEloquentQuery()
            ->with(['position', 'createdBy', 'updatedBy', 'deletedBy']);

        if (auth()->user()?->can('Restore:MsEmployee')) {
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
            'index' => ListMsEmployees::route('/'),
            'create' => CreateMsEmployee::route('/create'),
            'view' => ViewMsEmployee::route('/{record}'),
            'edit' => EditMsEmployee::route('/{record}/edit'),
        ];
    }
}
