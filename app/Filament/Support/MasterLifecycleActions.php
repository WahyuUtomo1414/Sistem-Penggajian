<?php

namespace App\Filament\Support;

use App\Models\BaseMasterModel;
use App\Services\Master\MasterLifecycleService;
use DomainException;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;

class MasterLifecycleActions
{
    public static function delete(): DeleteAction
    {
        return DeleteAction::make()->label('Hapus')
            ->using(fn (BaseMasterModel $record): bool => self::execute($record, false));
    }

    public static function restore(): RestoreAction
    {
        return RestoreAction::make()->label('Pulihkan')
            ->using(fn (BaseMasterModel $record): bool => self::execute($record, true));
    }

    protected static function execute(BaseMasterModel $record, bool $restore): bool
    {
        try {
            $service = app(MasterLifecycleService::class);

            return $restore ? $service->restore($record) : $service->delete($record);
        } catch (DomainException $exception) {
            Notification::make()->danger()->title('Aksi tidak dapat diproses')->body($exception->getMessage())->send();

            throw new Halt;
        }
    }
}
