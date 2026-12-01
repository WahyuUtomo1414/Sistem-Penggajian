<?php

namespace App\Filament\Resources\TransPayrollHds\Pages;

use App\Filament\Resources\TransPayrollHds\TransPayrollHdResource;
use App\Models\TransPayrollHd;
use App\Services\Payroll\GeneratePayrollService;
use App\Traits\NotifiesServiceErrors;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTransPayrollHd extends CreateRecord
{
    use NotifiesServiceErrors;

    protected static string $resource = TransPayrollHdResource::class;

    protected static ?string $title = 'Generate Penggajian';

    protected static bool $canCreateAnother = false;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $service = app(GeneratePayrollService::class);

        /** @var TransPayrollHd $header */
        $header = $this->runServiceCall(
            fn (): Model => $service->execute($data),
        );

        if ($service->lastPartialEmployees !== []) {
            Notification::make()
                ->warning()
                ->title('Karyawan masa kerja sebagian periode tidak disertakan')
                ->body('Belum didukung prorata: '.implode(', ', $service->lastPartialEmployees).'.')
                ->persistent()
                ->send();
        }

        return $header;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        /** @var TransPayrollHd $record */
        $record = $this->getRecord();
        $periodLabel = $record->period->translatedFormat('F Y');

        return "Penggajian {$periodLabel} untuk {$record->employee_count} karyawan berhasil dibuat.";
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
