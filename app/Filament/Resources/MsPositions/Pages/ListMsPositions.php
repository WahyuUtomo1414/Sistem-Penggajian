<?php

namespace App\Filament\Resources\MsPositions\Pages;

use App\Filament\Resources\MsPositions\MsPositionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMsPositions extends ListRecords
{
    protected static string $resource = MsPositionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Jabatan'),
        ];
    }
}
