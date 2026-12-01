<?php

namespace App\Filament\Resources\MsPositions;

use App\Filament\Resources\MsPositions\Pages\CreateMsPosition;
use App\Filament\Resources\MsPositions\Pages\EditMsPosition;
use App\Filament\Resources\MsPositions\Pages\ListMsPositions;
use App\Filament\Resources\MsPositions\Pages\ViewMsPosition;
use App\Filament\Resources\MsPositions\Schemas\MsPositionForm;
use App\Filament\Resources\MsPositions\Schemas\MsPositionInfolist;
use App\Filament\Resources\MsPositions\Tables\MsPositionsTable;
use App\Models\MsPosition;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class MsPositionResource extends Resource
{
    protected static ?string $model = MsPosition::class;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationLabel = 'Jabatan';

    protected static ?string $modelLabel = 'Jabatan';

    protected static ?string $pluralModelLabel = 'Jabatan';

    protected static ?string $slug = 'positions';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return MsPositionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MsPositionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MsPositionsTable::configure($table);
    }

    /**
     * @return Builder<MsPosition>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['createdBy', 'updatedBy', 'deletedBy']);
    }

    /**
     * @return Builder<MsPosition>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        $query = parent::getRecordRouteBindingEloquentQuery()
            ->with(['createdBy', 'updatedBy', 'deletedBy']);

        if (auth()->user()?->can('Restore:MsPosition')) {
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
            'index' => ListMsPositions::route('/'),
            'create' => CreateMsPosition::route('/create'),
            'view' => ViewMsPosition::route('/{record}'),
            'edit' => EditMsPosition::route('/{record}/edit'),
        ];
    }
}
