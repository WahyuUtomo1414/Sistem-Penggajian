<?php

namespace App\Filament\Resources\TransPayrollHds\Pages;

use App\Filament\Resources\TransPayrollHds\TransPayrollHdResource;
use App\Models\TransPayrollHd;
use App\Services\Payroll\ApprovePayrollService;
use App\Services\Payroll\DeletePayrollService;
use App\Services\Payroll\MarkPayrollPaidService;
use App\Services\Payroll\RecalculatePayrollService;
use App\Services\Payroll\RestorePayrollService;
use App\Services\Payroll\ReturnPayrollToDraftService;
use App\Services\Payroll\UpdatePayrollNotesService;
use App\Support\MoneyFormatter;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;

class ViewTransPayrollHd extends ViewRecord
{
    protected static string $resource = TransPayrollHdResource::class;

    #[On('payrollDetailUpdated')]
    public function refreshPayrollTotals(): void
    {
        $this->getRecord()->refresh();
    }

    /**
     * Keep the modal open and show why the service rejected the input.
     */
    protected function notifyValidationFailure(ValidationException $exception): never
    {
        Notification::make()
            ->danger()
            ->title('Validasi gagal')
            ->body(collect($exception->errors())->flatten()->implode(' '))
            ->send();

        throw new Halt;
    }

    public function refreshPayrollHeader(): void
    {
        $this->redirect(static::getResource()::getUrl('view', ['record' => $this->getRecord()]), navigate: true);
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
                        $this->refreshPayrollHeader();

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
                        $this->refreshPayrollHeader();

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

            Action::make('approve')
                ->label('Sahkan Penggajian')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Sahkan Batch Penggajian')
                ->modalDescription(function (): string {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();
                    $periodLabel = $record->period->translatedFormat('F Y');
                    $net = MoneyFormatter::format($record->total_net);

                    return "Penggajian {$periodLabel} untuk {$record->employee_count} karyawan dengan total gaji bersih {$net} akan disahkan. Setelah disahkan, rincian slip dan rekap absensi periode ini akan terkunci.";
                })
                ->visible(function (): bool {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    return ! $record->trashed()
                        && $record->isDraft()
                        && (bool) auth()->user()?->can('approve', $record);
                })
                ->action(function (): void {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    try {
                        $this->record = app(ApprovePayrollService::class)->execute($record);
                        $this->refreshPayrollHeader();

                        Notification::make()
                            ->success()
                            ->title('Batch penggajian berhasil disahkan')
                            ->body('Rincian slip dan rekap absensi periode ini kini terkunci.')
                            ->send();
                    } catch (DomainException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Pengesahan ditolak')
                            ->body($exception->getMessage())
                            ->send();
                    }
                }),

            Action::make('returnToDraft')
                ->label('Kembalikan ke Draft')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('warning')
                ->modalHeading('Kembalikan Penggajian ke Draft')
                ->modalDescription('Metadata pengesahan akan dikosongkan dan rekap absensi periode ini akan terbuka kembali untuk koreksi.')
                ->visible(function (): bool {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    return ! $record->trashed()
                        && $record->isApproved()
                        && (bool) auth()->user()?->can('returnToDraft', $record);
                })
                ->form([
                    Textarea::make('reason')
                        ->label('Alasan Pengembalian')
                        ->required()
                        ->rows(3)
                        ->placeholder('Jelaskan alasan pengembalian batch ke status Draft'),
                ])
                ->action(function (array $data): void {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    try {
                        $this->record = app(ReturnPayrollToDraftService::class)->execute($record, (string) ($data['reason'] ?? ''));
                        $this->refreshPayrollHeader();

                        Notification::make()
                            ->success()
                            ->title('Batch dikembalikan ke Draft')
                            ->body('Alasan telah dicatat dan rekap absensi kembali dapat dikoreksi.')
                            ->send();
                    } catch (ValidationException $exception) {
                        $this->notifyValidationFailure($exception);
                    } catch (DomainException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Gagal mengembalikan ke Draft')
                            ->body($exception->getMessage())
                            ->send();
                    }
                }),

            Action::make('markPaid')
                ->label('Tandai Dibayar')
                ->icon('heroicon-o-currency-dollar')
                ->color('success')
                ->modalHeading('Tandai Seluruh Batch Dibayar')
                ->modalDescription('Pastikan pembayaran seluruh karyawan dalam batch ini telah selesai dilakukan. Status Dibayar bersifat final dan slip akan tersedia bagi karyawan.')
                ->visible(function (): bool {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    return ! $record->trashed()
                        && $record->isApproved()
                        && (bool) auth()->user()?->can('markPaid', $record);
                })
                ->form([
                    DatePicker::make('payment_date')
                        ->label('Tanggal Pembayaran Aktual')
                        ->required()
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->default(fn (): string => now()->toDateString())
                        ->minDate(fn () => $this->getRecord()->approved_at?->copy()->startOfDay())
                        ->maxDate(fn () => now()->endOfDay())
                        ->validationMessages([
                            'after_or_equal' => 'Tanggal pembayaran aktual tidak boleh sebelum tanggal pengesahan.',
                            'before_or_equal' => 'Tanggal pembayaran aktual tidak boleh melewati tanggal hari ini.',
                        ])
                        ->helperText('Tidak boleh melewati hari ini dan tidak boleh sebelum tanggal pengesahan.'),
                ])
                ->action(function (array $data): void {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    try {
                        $this->record = app(MarkPayrollPaidService::class)->execute($record, (string) ($data['payment_date'] ?? ''));
                        $this->refreshPayrollHeader();

                        Notification::make()
                            ->success()
                            ->title('Batch penggajian ditandai Dibayar')
                            ->body('Slip gaji kini dapat diakses oleh masing-masing karyawan.')
                            ->send();
                    } catch (ValidationException $exception) {
                        $this->notifyValidationFailure($exception);
                    } catch (DomainException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Gagal menandai Dibayar')
                            ->body($exception->getMessage())
                            ->send();
                    }
                }),

            Action::make('deleteDraft')
                ->label('Hapus Draft')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Hapus Batch Draft')
                ->modalDescription('Header dan seluruh detail slip draft akan dipindahkan ke Data Terhapus dan masih dapat dipulihkan kembali.')
                ->visible(function (): bool {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    return ! $record->trashed()
                        && $record->isDraft()
                        && (bool) auth()->user()?->can('delete', $record);
                })
                ->action(function (): void {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    try {
                        app(DeletePayrollService::class)->execute($record);

                        Notification::make()
                            ->success()
                            ->title('Batch draft berhasil dihapus')
                            ->send();

                        $this->redirect(static::getResource()::getUrl('index'));
                    } catch (DomainException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Gagal menghapus draft')
                            ->body($exception->getMessage())
                            ->send();
                    }
                }),

            Action::make('restoreDraft')
                ->label('Pulihkan Draft')
                ->icon('heroicon-o-arrow-uturn-up')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Pulihkan Batch Draft')
                ->modalDescription('Header dan himpunan detail draft yang terhapus akan dipulihkan kembali.')
                ->visible(function (): bool {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    return $record->trashed()
                        && $record->isDraft()
                        && (bool) auth()->user()?->can('restore', $record);
                })
                ->action(function (): void {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    try {
                        $result = app(RestorePayrollService::class)->execute($record);
                        $this->record = $result['payroll'];
                        $this->refreshPayrollHeader();

                        $body = $result['needs_recalculate']
                            ? 'Data sumber telah berubah sejak dihapus. Jalankan Hitung Ulang sebelum mengesahkan.'
                            : 'Batch draft dan rincian slip berhasil dipulihkan.';

                        Notification::make()
                            ->status($result['needs_recalculate'] ? 'warning' : 'success')
                            ->title('Batch draft dipulihkan')
                            ->body($body)
                            ->send();
                    } catch (DomainException $exception) {
                        Notification::make()
                            ->danger()
                            ->title('Gagal memulihkan draft')
                            ->body($exception->getMessage())
                            ->send();
                    }
                }),

            Action::make('printRecap')
                ->label('Cetak Rekap')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->visible(function (): bool {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    return ! $record->trashed() && (bool) auth()->user()?->can('Access:PayrollReport');
                })
                ->url(function (): string {
                    /** @var TransPayrollHd $record */
                    $record = $this->getRecord();

                    return route('payroll.report.pdf', [
                        'period' => $record->period->toDateString(),
                        'status' => $record->statusEnum()?->value ?? 'all',
                    ]);
                })
                ->openUrlInNewTab(),
        ];
    }
}
