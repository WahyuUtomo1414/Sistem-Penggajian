<?php

namespace App\Filament\Resources\TransAttendances\Pages;

use App\Filament\Resources\TransAttendances\TransAttendanceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTransAttendances extends ListRecords
{
    protected static string $resource = TransAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tambah Rekap Absensi'),
        ];
    }
}
