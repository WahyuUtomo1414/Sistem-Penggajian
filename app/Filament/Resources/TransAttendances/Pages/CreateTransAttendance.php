<?php

namespace App\Filament\Resources\TransAttendances\Pages;

use App\Filament\Resources\TransAttendances\TransAttendanceResource;
use App\Services\Attendance\SaveAttendanceService;
use App\Traits\NotifiesServiceErrors;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTransAttendance extends CreateRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = TransAttendanceResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->runServiceCall(
            fn (): Model => app(SaveAttendanceService::class)->execute($data),
        );
    }
}
