<?php

namespace App\Filament\Resources\MsEmployees\Pages;

use App\Filament\Resources\MsEmployees\MsEmployeeResource;
use App\Services\Master\SaveEmployeeService;
use App\Traits\NotifiesServiceErrors;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMsEmployee extends CreateRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = MsEmployeeResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->runServiceCall(
            fn (): Model => app(SaveEmployeeService::class)->execute($data),
        );
    }
}
