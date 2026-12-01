<?php

namespace App\Filament\Resources\TransPayrollHds;

use App\Filament\Resources\TransPayrollHds\Pages\CreateTransPayrollHd;
use App\Filament\Resources\TransPayrollHds\Pages\ListTransPayrollHds;
use App\Filament\Resources\TransPayrollHds\Pages\ViewTransPayrollHd;
use App\Filament\Resources\TransPayrollHds\RelationManagers\DetailsRelationManager;
use App\Filament\Resources\TransPayrollHds\Schemas\TransPayrollHdForm;
use App\Filament\Resources\TransPayrollHds\Schemas\TransPayrollHdInfolist;
use App\Filament\Resources\TransPayrollHds\Tables\TransPayrollHdsTable;
use App\Models\TransPayrollHd;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class TransPayrollHdResource extends Resource
{
    protected static ?string $model = TransPayrollHd::class;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Penggajian';

    protected static ?string $modelLabel = 'Penggajian';

    protected static ?string $pluralModelLabel = 'Penggajian';

    protected static ?string $slug = 'payrolls';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return TransPayrollHdForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TransPayrollHdInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TransPayrollHdsTable::configure($table);
    }

    /**
     * @return list<class-string>
     */
    public static function getRelations(): array
    {
        return [
            DetailsRelationManager::class,
        ];
    }

    /**
     * @return Builder<TransPayrollHd>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['status', 'approvedBy', 'paidBy', 'createdBy', 'updatedBy', 'deletedBy']);
    }

    /**
     * @return Builder<TransPayrollHd>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        $query = parent::getRecordRouteBindingEloquentQuery()
            ->with(['status', 'approvedBy', 'paidBy', 'createdBy', 'updatedBy', 'deletedBy']);

        if (auth()->user()?->can('Restore:TransPayrollHd')) {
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
            'index' => ListTransPayrollHds::route('/'),
            'create' => CreateTransPayrollHd::route('/create'),
            'view' => ViewTransPayrollHd::route('/{record}'),
        ];
    }
}
