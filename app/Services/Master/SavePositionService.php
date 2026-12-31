<?php

namespace App\Services\Master;

use App\Enums\AutoCodePrefix;
use App\Models\MsPosition;
use App\Services\Shared\GenerateCodeService;
use App\Support\MoneyFormatter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SavePositionService
{
    public function __construct(
        protected GenerateCodeService $codeService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?MsPosition $position = null): MsPosition
    {
        if ($position === null) {
            Gate::authorize('create', MsPosition::class);
        } else {
            Gate::authorize('update', $position);
        }

        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => 'Nama Jabatan wajib diisi.',
            ]);
        }

        $basicSalary = MoneyFormatter::normalizeWholeRupiah($data['basic_salary'] ?? null, 'basic_salary', 'Gaji Pokok');
        $allowance = MoneyFormatter::normalizeWholeRupiah($data['position_allowance'] ?? '0', 'position_allowance', 'Tunjangan Jabatan');
        $deductionPerDay = MoneyFormatter::normalizeWholeRupiah($data['absence_deduction_per_day'] ?? '0', 'absence_deduction_per_day', 'Potongan Alpa per Hari');
        $active = (bool) ($data['active'] ?? true);
        $description = isset($data['description']) && trim((string) $data['description']) !== ''
            ? trim((string) $data['description'])
            : null;

        return DB::transaction(function () use ($position, $name, $basicSalary, $allowance, $deductionPerDay, $active, $description): MsPosition {
            if ($position === null) {
                $record = MsPosition::query()->create([
                    'code' => $this->codeService->generateMasterCode(AutoCodePrefix::Position),
                    'name' => $name,
                    'basic_salary' => $basicSalary,
                    'position_allowance' => $allowance,
                    'absence_deduction_per_day' => $deductionPerDay,
                    'active' => $active,
                    'description' => $description,
                ]);

                activity('master')
                    ->causedBy(Auth::user())
                    ->performedOn($record)
                    ->withProperties([
                        'code' => $record->code,
                        'name' => $record->name,
                        'active' => $record->active,
                    ])
                    ->log('Jabatan baru dibuat');

                return $record->refresh();
            }

            $locked = MsPosition::query()->whereKey($position->getKey())->lockForUpdate()->firstOrFail();

            $locked->update([
                'name' => $name,
                'basic_salary' => $basicSalary,
                'position_allowance' => $allowance,
                'absence_deduction_per_day' => $deductionPerDay,
                'active' => $active,
                'description' => $description,
            ]);

            activity('master')
                ->causedBy(Auth::user())
                ->performedOn($locked)
                ->withProperties([
                    'code' => $locked->code,
                    'name' => $locked->name,
                    'active' => $locked->active,
                ])
                ->log('Data jabatan diperbarui');

            return $locked->refresh();
        }, attempts: 3);
    }
}
