<?php

namespace App\Services\Master;

use App\Enums\AutoCodePrefix;
use App\Models\MsEmployee;
use App\Models\MsPosition;
use App\Services\Shared\GenerateCodeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SaveEmployeeService
{
    public function __construct(
        protected GenerateCodeService $codeService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?MsEmployee $employee = null): MsEmployee
    {
        if ($employee === null) {
            Gate::authorize('create', MsEmployee::class);
        } else {
            Gate::authorize('update', $employee);
        }

        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'Nama Lengkap wajib diisi.',
            ]);
        }

        $positionId = (int) ($data['position_id'] ?? 0);
        $position = MsPosition::query()->whereKey($positionId)->first();

        if ($position === null) {
            throw ValidationException::withMessages([
                'position_id' => 'Jabatan wajib dipilih.',
            ]);
        }

        $isChangingPosition = $employee === null || (int) $employee->position_id !== (int) $position->id;

        if ($isChangingPosition && ! $position->active) {
            throw ValidationException::withMessages([
                'position_id' => 'Jabatan yang dipilih harus dalam status aktif.',
            ]);
        }

        if (empty($data['joined_at'])) {
            throw ValidationException::withMessages([
                'joined_at' => 'Tanggal Masuk wajib diisi.',
            ]);
        }

        $joinedAt = Carbon::parse($data['joined_at'])->startOfDay();
        $resignedAt = ! empty($data['resigned_at']) ? Carbon::parse($data['resigned_at'])->startOfDay() : null;

        if ($resignedAt !== null && $resignedAt->lt($joinedAt)) {
            throw ValidationException::withMessages([
                'resigned_at' => 'Tanggal Keluar tidak boleh sebelum Tanggal Masuk.',
            ]);
        }

        $payload = [
            'name' => $name,
            'position_id' => $position->id,
            'joined_at' => $joinedAt->toDateString(),
            'resigned_at' => $resignedAt?->toDateString(),
            'email' => $this->nullableString($data['email'] ?? null),
            'phone' => $this->nullableString($data['phone'] ?? null),
            'address' => $this->nullableString($data['address'] ?? null),
            'bank_name' => $this->nullableString($data['bank_name'] ?? null),
            'bank_account_number' => $this->nullableString($data['bank_account_number'] ?? null),
            'bank_account_name' => $this->nullableString($data['bank_account_name'] ?? null),
            'active' => (bool) ($data['active'] ?? true),
        ];

        return DB::transaction(function () use ($employee, $payload): MsEmployee {
            if ($employee === null) {
                $record = MsEmployee::query()->create(array_merge($payload, [
                    'code' => $this->codeService->generateMasterCode(AutoCodePrefix::Employee),
                ]));

                activity('master')
                    ->causedBy(Auth::user())
                    ->performedOn($record)
                    ->withProperties([
                        'code' => $record->code,
                        'name' => $record->name,
                        'position_id' => $record->position_id,
                        'active' => $record->active,
                    ])
                    ->log('Karyawan baru dibuat');

                return $record->refresh();
            }

            $locked = MsEmployee::query()->whereKey($employee->getKey())->lockForUpdate()->firstOrFail();
            $locked->update($payload);

            activity('master')
                ->causedBy(Auth::user())
                ->performedOn($locked)
                ->withProperties([
                    'code' => $locked->code,
                    'name' => $locked->name,
                    'position_id' => $locked->position_id,
                    'active' => $locked->active,
                ])
                ->log('Data karyawan diperbarui');

            return $locked->refresh();
        }, attempts: 3);
    }

    protected function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
