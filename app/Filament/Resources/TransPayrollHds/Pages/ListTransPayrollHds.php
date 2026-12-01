<?php

namespace App\Filament\Resources\TransPayrollHds\Pages;

use App\Filament\Resources\TransPayrollHds\TransPayrollHdResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTransPayrollHds extends ListRecords
{
    protected static string $resource = TransPayrollHdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Generate Penggajian'),
        ];
    }
}
