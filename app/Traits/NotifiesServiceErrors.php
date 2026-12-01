<?php

namespace App\Traits;

use DomainException;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

trait NotifiesServiceErrors
{
    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    protected function runServiceCall(callable $callback, string $statePathPrefix = 'data'): mixed
    {
        try {
            return $callback();
        } catch (AuthorizationException $exception) {
            throw $exception;
        } catch (ValidationException $exception) {
            $mappedErrors = [];
            $generalMessages = [];

            foreach ($exception->errors() as $field => $messages) {
                if (is_string($field) && $field !== '' && ! str_starts_with($field, '_')) {
                    $key = $statePathPrefix !== '' && ! str_starts_with($field, "{$statePathPrefix}.")
                        ? "{$statePathPrefix}.{$field}"
                        : $field;
                    $mappedErrors[$key] = $messages;
                } else {
                    foreach ($messages as $message) {
                        $generalMessages[] = $message;
                    }
                }
            }

            if ($generalMessages !== []) {
                Notification::make()
                    ->danger()
                    ->title('Validasi gagal')
                    ->body(implode(' ', $generalMessages))
                    ->send();
            }

            if ($mappedErrors !== []) {
                throw ValidationException::withMessages($mappedErrors);
            }

            throw new Halt;
        } catch (DomainException $exception) {
            Notification::make()
                ->danger()
                ->title('Aksi tidak dapat diproses')
                ->body($exception->getMessage())
                ->send();

            throw new Halt;
        } catch (Throwable $exception) {
            Log::error('Service execution error', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'actor_id' => auth()->id(),
            ]);

            Notification::make()
                ->danger()
                ->title('Terjadi kesalahan sistem')
                ->body('Permintaan tidak dapat diproses saat ini. Silakan periksa kembali data Anda atau coba lagi.')
                ->send();

            throw new Halt;
        }
    }
}
