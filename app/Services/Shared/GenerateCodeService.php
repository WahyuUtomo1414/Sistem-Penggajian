<?php

namespace App\Services\Shared;

use App\Enums\AutoCodePrefix;
use App\Models\SysCodeSequence;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GenerateCodeService
{
    public function generateMasterCode(AutoCodePrefix $prefix): string
    {
        if ($prefix === AutoCodePrefix::Payroll) {
            throw new RuntimeException('Gunakan generatePayrollCode() untuk kode penggajian.');
        }

        $nextNumber = $this->incrementSequence($prefix->value, 0, 0);

        return sprintf('%s%04d', $prefix->value, $nextNumber);
    }

    public function generatePayrollCode(CarbonInterface $period): string
    {
        $year = (int) $period->format('Y');
        $month = (int) $period->format('m');
        $shortYear = $period->format('y');

        $nextNumber = $this->incrementSequence(AutoCodePrefix::Payroll->value, $year, $month);

        return sprintf('%s/%s/%02d/%04d', AutoCodePrefix::Payroll->value, $shortYear, $month, $nextNumber);
    }

    protected function incrementSequence(string $prefix, int $year, int $month): int
    {
        $callback = function () use ($prefix, $year, $month): int {
            $sequence = $this->lockOrCreateSequenceRow($prefix, $year, $month);
            $sequence->last_number = $sequence->last_number + 1;
            $sequence->save();

            return (int) $sequence->last_number;
        };

        return DB::transactionLevel() > 0 ? $callback() : DB::transaction($callback);
    }

    public function lockOrCreateSequenceRow(string $prefix, int $year, int $month): SysCodeSequence
    {
        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $sequence = SysCodeSequence::query()
                ->where('prefix', $prefix)
                ->where('year', $year)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            if ($sequence !== null) {
                return $sequence;
            }

            try {
                SysCodeSequence::query()->create([
                    'prefix' => $prefix,
                    'year' => $year,
                    'month' => $month,
                    'last_number' => 0,
                ]);
            } catch (QueryException $exception) {
                if (! $this->isUniqueConstraintViolation($exception) || $attempt === $maxAttempts) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Gagal mengunci urutan kode otomatis. Silakan coba lagi.');
    }

    protected function isUniqueConstraintViolation(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;

        return $sqlState === '23000' || $driverCode === 1062 || $driverCode === 19;
    }
}
