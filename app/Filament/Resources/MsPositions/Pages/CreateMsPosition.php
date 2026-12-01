<?php

namespace App\Filament\Resources\MsPositions\Pages;

use App\Filament\Resources\MsPositions\MsPositionResource;
use App\Services\Master\SavePositionService;
use App\Traits\NotifiesServiceErrors;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMsPosition extends CreateRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = MsPositionResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return $this->runServiceCall(
            fn (): Model => app(SavePositionService::class)->execute($data),
        );
    }
}
