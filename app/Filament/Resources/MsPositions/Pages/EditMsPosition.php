<?php

namespace App\Filament\Resources\MsPositions\Pages;

use App\Filament\Resources\MsPositions\MsPositionResource;
use App\Models\MsPosition;
use App\Services\Master\SavePositionService;
use App\Traits\NotifiesServiceErrors;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditMsPosition extends EditRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = MsPositionResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var MsPosition $record */
        return $this->runServiceCall(
            fn (): Model => app(SavePositionService::class)->execute($data, $record),
        );
    }
}
