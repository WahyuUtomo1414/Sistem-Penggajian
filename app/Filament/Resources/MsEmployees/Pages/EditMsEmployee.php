<?php

namespace App\Filament\Resources\MsEmployees\Pages;

use App\Filament\Resources\MsEmployees\MsEmployeeResource;
use App\Models\MsEmployee;
use App\Services\Master\SaveEmployeeService;
use App\Traits\NotifiesServiceErrors;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMsEmployee extends EditRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = MsEmployeeResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var MsEmployee $record */
        return $this->runServiceCall(
            fn (): Model => app(SaveEmployeeService::class)->execute($data, $record),
        );
    }
}
