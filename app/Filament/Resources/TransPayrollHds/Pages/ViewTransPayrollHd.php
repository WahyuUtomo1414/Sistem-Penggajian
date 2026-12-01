<?php

namespace App\Filament\Resources\TransPayrollHds\Pages;

use App\Filament\Resources\TransPayrollHds\TransPayrollHdResource;
use App\Models\TransPayrollHd;
use App\Services\Payroll\RecalculatePayrollService;
use App\Services\Payroll\UpdatePayrollNotesService;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Livewire\Attributes\On;

class ViewTransPayrollHd extends ViewRecord
{
    protected static string $resource = TransPayrollHdResource::class;

    #[On('refreshPayrollHeader')]
    public function refreshPayrollHeader(): void
    {
        $this->refreshFormData([
            'employee_count',
            'total_gross',
            'total_deduction',
            'total_net',
            'notes',
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recalculate')
                ->label('Hitung Ulang')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Hitung Ulang Batch Draft')
                ->modalDescription('Snapshot data karyawan, jabatan, dan rekap absensi akan disegarkan dari sumber terkini. Input bonus dan potongan tambahan untuk karyawan yang tetap masuk roster akan dipertahankan.')
                ->visible(function (): bool {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    return ! $record->trashed()
                        && $record->isDraft()
                        && (bool) auth()->user()?->can('recalculate', $record);
                })
                ->action(function (): void {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    try {
                        $result = app(RecalculatePayrollService::class)->execute($record);
                        $this->record = $result['payroll'];
                        $this->refreshFormData(['employee_count', 'total_gross', 'total_deduction', 'total_net']);

                        $summaryParts = ["Diperbarui: {$result['updated']} karyawan."];

                        if ($result['added'] !== []) {
                            $summaryParts[] = 'Masuk roster: '.implode(', ', $result['added']).'.';
                        }

                        if ($result['removed'] !== []) {
                            $summaryParts[] = 'Keluar roster: '.implode(', ', $result['removed']).'.';
                        }

                        Notification::make()
                            ->success()
                            ->title('Batch draft berhasil dihitung ulang')
                            ->body(implode(' ', $summaryParts))
                            ->send();
                    } catch (DomainException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Hitung ulang gagal')
                            ->body($exception->getMessage())
                            ->send();
                    }
                }),

            Action::make('updateNotes')
                ->label('Ubah Catatan')
                ->icon('heroicon-o-pencil-square')
                ->color('gray')
                ->visible(function (): bool {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    return ! $record->trashed()
                        && $record->isDraft()
                        && (bool) auth()->user()?->can('recalculate', $record);
                })
                ->form([
                    Textarea::make('notes')
                        ->label('Catatan Batch')
                        ->rows(3)
                        ->default(fn (): ?string => $this->getRecord()->notes),
                ])
                ->action(function (array $data): void {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    try {
                        $this->record = app(UpdatePayrollNotesService::class)->execute($record, $data['notes'] ?? null);
                        $this->refreshFormData(['notes']);

                        Notification::make()
                            ->success()
                            ->title('Catatan batch berhasil diperbarui')
                            ->send();
                    } catch (DomainException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Gagal memperbarui catatan')
                            ->body($exception->getMessage())
                            ->send();
                    }
                }),
        ];
    }
}
