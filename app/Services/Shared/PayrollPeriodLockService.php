<?php

namespace App\Services\Shared;

use App\Enums\AutoCodePrefix;
use App\Enums\PayrollStatus;
use App\Models\SysCodeSequence;
use App\Models\TransPayrollHd;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollPeriodLockService
{
    public function __construct(
        protected GenerateCodeService $codeService,
    ) {}

    public function normalizePeriod(CarbonInterface|string $period): Carbon
    {
        if ($period instanceof CarbonInterface) {
            return Carbon::instance($period)->startOfMonth()->startOfDay();
        }

        $raw = trim($period);

        if (preg_match('/^\d{4}-\d{2}$/', $raw) === 1) {
            return Carbon::createFromFormat('Y-m-d', "{$raw}-01")->startOfDay();
        }

        return Carbon::parse($raw)->startOfMonth()->startOfDay();
    }

    public function lockPeriod(CarbonInterface $period): SysCodeSequence
    {
        if (DB::transactionLevel() === 0) {
            throw new RuntimeException('PayrollPeriodLockService::lockPeriod() wajib dipanggil di dalam transaksi database.');
        }

        $normalized = $this->normalizePeriod($period);

        return $this->codeService->lockOrCreateSequenceRow(
            AutoCodePrefix::Payroll->value,
            (int) $normalized->format('Y'),
            (int) $normalized->format('m'),
        );
    }

    public function assertPeriodNotLockedForAttendance(CarbonInterface $period): void
    {
        $normalized = $this->normalizePeriod($period);

        $header = TransPayrollHd::query()
            ->with('status')
            ->whereDate('period', $normalized->toDateString())
            ->lockForUpdate()
            ->first();

        if ($header === null) {
            return;
        }

        if ($header->isApproved() || $header->isPaid()) {
            $periodLabel = $normalized->translatedFormat('F Y');

            throw new DomainException(
                "Rekap absensi periode {$periodLabel} tidak dapat diubah atau dihapus karena penggajian sudah disahkan atau dibayar."
            );
        }
    }

    public function isPeriodLocked(CarbonInterface $period): bool
    {
        $normalized = $this->normalizePeriod($period);

        return TransPayrollHd::query()
            ->whereDate('period', $normalized->toDateString())
            ->whereHas('status', function ($query): void {
                $query->where('type', PayrollStatus::TYPE)
                    ->whereIn('code', [PayrollStatus::Approved->value, PayrollStatus::Paid->value]);
            })
            ->exists();
    }
}
