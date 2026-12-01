<?php

namespace App\Filament\Resources\MsPositions\Pages;

use App\Filament\Resources\MsPositions\MsPositionResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewMsPosition extends ViewRecord
{
    protected static string $resource = MsPositionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Ubah'),
        ];
    }
}
