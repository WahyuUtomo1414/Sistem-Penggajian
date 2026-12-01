<?php

namespace App\Filament\Resources\TransAttendances\Pages;

use App\Filament\Resources\TransAttendances\TransAttendanceResource;
use App\Models\TransAttendance;
use App\Services\Attendance\SaveAttendanceService;
use App\Traits\NotifiesServiceErrors;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTransAttendance extends EditRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = TransAttendanceResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var TransAttendance $record */
        $record = $this->getRecord();
        $data['period'] = $record->period->toDateString();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var TransAttendance $record */
        return $this->runServiceCall(
            fn (): Model => app(SaveAttendanceService::class)->execute($data, $record),
        );
    }
}
