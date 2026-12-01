<?php

namespace App\Filament\Resources\TransAttendances\Pages;

use App\Filament\Resources\TransAttendances\TransAttendanceResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewTransAttendance extends ViewRecord
{
    protected static string $resource = TransAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Ubah'),
        ];
    }
}
