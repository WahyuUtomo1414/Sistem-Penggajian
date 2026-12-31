<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Models\MsEmployee;
use App\Models\MsPosition;
use App\Models\SysCodeSequence;
use App\Models\TransAttendance;
use App\Models\TransPayrollDt;
use App\Models\TransPayrollHd;
use App\Models\User;
use App\Services\Attendance\SaveAttendanceService;
use App\Services\Payroll\ApprovePayrollService;
use App\Services\Payroll\GeneratePayrollService;
use App\Services\Payroll\MarkPayrollPaidService;
use App\Services\Payroll\UpdatePayrollDetailService;
use App\Services\Shared\PayrollPeriodLockService;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoPayrollSeeder extends Seeder
{
    /**
     * Riwayat sebelum November 2026. Karyawan yang tidak disebut hadir penuh.
     * Isi absences per karyawan: [izin, sakit, alpa].
     *
     * @var array<string, array{paid_on: string, working_days: int, absences: array<string, array{int, int, int}>, bonuses: array<string, string>}>
     */
    protected const HISTORY = [
        '2026-06-01' => [
            'paid_on' => '2026-06-30',
            'working_days' => 22,
            'absences' => [
                'EMP0001' => [1, 0, 0],
                'EMP0003' => [0, 0, 1],
                'EMP0004' => [1, 1, 0],
                'EMP0006' => [2, 0, 0],
                'EMP0008' => [0, 0, 2],
                'EMP0009' => [0, 1, 0],
            ],
            'bonuses' => ['EMP0005' => '100000'],
        ],
        '2026-07-01' => [
            'paid_on' => '2026-07-31',
            'working_days' => 23,
            'absences' => [
                'EMP0002' => [1, 0, 0],
                'EMP0003' => [0, 0, 2],
                'EMP0005' => [0, 2, 0],
                'EMP0007' => [1, 0, 1],
                'EMP0008' => [0, 0, 3],
                'EMP0010' => [0, 1, 0],
            ],
            'bonuses' => ['EMP0003' => '75000', 'EMP0009' => '100000'],
        ],
        '2026-08-01' => [
            'paid_on' => '2026-08-31',
            'working_days' => 21,
            'absences' => [
                'EMP0001' => [2, 0, 0],
                'EMP0004' => [1, 0, 1],
                'EMP0005' => [0, 0, 1],
                'EMP0006' => [0, 2, 0],
                'EMP0008' => [1, 0, 2],
                'EMP0010' => [1, 0, 0],
            ],
            'bonuses' => ['EMP0003' => '150000', 'EMP0007' => '150000'],
        ],
        '2026-09-01' => [
            'paid_on' => '2026-09-30',
            'working_days' => 22,
            'absences' => [
                'EMP0002' => [0, 1, 0],
                'EMP0003' => [0, 2, 0],
                'EMP0004' => [1, 0, 0],
                'EMP0007' => [0, 1, 0],
                'EMP0008' => [1, 0, 1],
                'EMP0009' => [0, 2, 0],
                'EMP0010' => [1, 0, 1],
            ],
            'bonuses' => ['EMP0006' => '100000'],
        ],
        '2026-10-01' => [
            'paid_on' => '2026-10-30',
            'working_days' => 22,
            'absences' => [
                'EMP0001' => [0, 1, 0],
                'EMP0003' => [1, 0, 1],
                'EMP0005' => [1, 0, 0],
                'EMP0006' => [0, 2, 0],
                'EMP0008' => [0, 0, 2],
                'EMP0009' => [2, 1, 0],
            ],
            'bonuses' => ['EMP0004' => '100000', 'EMP0010' => '125000'],
        ],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoPayrollSeeder tidak boleh dijalankan di environment production.');
        }

        $previousActor = Auth::user();

        try {
            Auth::setUser($this->resolveAdminActor());

            $this->seedPositions();
            $this->seedEmployees();
            $this->call(DemoUserSeeder::class);
            $this->seedAttendances();
            $this->seedPayrollBatches();
        } finally {
            $previousActor !== null ? Auth::setUser($previousActor) : Auth::forgetUser();
        }
    }

    protected function seedPositions(): void
    {
        $positions = [
            [
                'code' => 'JOB0001',
                'name' => 'Administrasi',
                'basic_salary' => '3000000.000000',
                'position_allowance' => '300000.000000',
                'absence_deduction_per_day' => '50000.000000',
                'description' => 'Jabatan administrasi umum dan data kepegawaian.',
            ],
            [
                'code' => 'JOB0002',
                'name' => 'Keuangan',
                'basic_salary' => '4000000.000000',
                'position_allowance' => '500000.000000',
                'absence_deduction_per_day' => '75000.000000',
                'description' => 'Jabatan pengelolaan keuangan dan penggajian.',
            ],
            [
                'code' => 'JOB0003',
                'name' => 'Staf Operasional',
                'basic_salary' => '2500000.000000',
                'position_allowance' => '250000.000000',
                'absence_deduction_per_day' => '40000.000000',
                'description' => 'Jabatan staf operasional harian.',
            ],
        ];

        foreach ($positions as $row) {
            $existing = MsPosition::withTrashed()->where('code', $row['code'])->first();

            if ($existing !== null) {
                if ($existing->trashed()) {
                    throw new RuntimeException('Data master demo telah dihapus. Pulihkan secara eksplisit melalui aplikasi sebelum menjalankan seeder.');
                }

                continue;
            }

            MsPosition::query()->create(array_merge($row, ['active' => true]));
        }

        $this->syncSequence(AutoCodePrefix::Position->value, 0, 0, 3);
    }

    protected function seedEmployees(): void
    {
        $employees = [
            ['code' => 'EMP0001', 'name' => 'Alya Pratama', 'position_code' => 'JOB0001', 'email' => 'alya@example.test'],
            ['code' => 'EMP0002', 'name' => 'Bima Saputra', 'position_code' => 'JOB0002', 'email' => 'bima@example.test'],
            ['code' => 'EMP0003', 'name' => 'Citra Lestari', 'position_code' => 'JOB0003', 'email' => 'citra@example.test'],
            ['code' => 'EMP0004', 'name' => 'Dimas Putra', 'position_code' => 'JOB0003', 'email' => 'dimas@example.test'],
            ['code' => 'EMP0005', 'name' => 'Eka Wulandari', 'position_code' => 'JOB0003', 'email' => 'eka@example.test'],
            ['code' => 'EMP0006', 'name' => 'Farhan Akbar', 'position_code' => 'JOB0003', 'email' => 'farhan@example.test'],
            ['code' => 'EMP0007', 'name' => 'Gita Maharani', 'position_code' => 'JOB0003', 'email' => 'gita@example.test'],
            ['code' => 'EMP0008', 'name' => 'Hadi Santoso', 'position_code' => 'JOB0003', 'email' => 'hadi@example.test'],
            ['code' => 'EMP0009', 'name' => 'Intan Permata', 'position_code' => 'JOB0003', 'email' => 'intan@example.test'],
            ['code' => 'EMP0010', 'name' => 'Joko Firmansyah', 'position_code' => 'JOB0003', 'email' => 'joko@example.test'],
        ];

        $positionIds = MsPosition::query()->pluck('id', 'code');

        foreach ($employees as $row) {
            $positionId = $positionIds[$row['position_code']] ?? null;

            if ($positionId === null) {
                throw new RuntimeException("Jabatan {$row['position_code']} tidak ditemukan.");
            }

            $existing = MsEmployee::withTrashed()->where('code', $row['code'])->first();

            if ($existing !== null) {
                if ($existing->trashed()) {
                    throw new RuntimeException('Data master demo telah dihapus. Pulihkan secara eksplisit melalui aplikasi sebelum menjalankan seeder.');
                }

                continue;
            }

            MsEmployee::query()->create([
                'code' => $row['code'],
                'name' => $row['name'],
                'position_id' => $positionId,
                'joined_at' => '2026-01-01',
                'resigned_at' => null,
                'email' => $row['email'],
                'active' => true,
            ]);
        }

        $this->syncSequence(AutoCodePrefix::Employee->value, 0, 0, 10);
    }

    protected function seedAttendances(): void
    {
        $rows = [
            // November 2026 (working_days = 21)
            ['EMP0001', '2026-11-01', 21, 20, 1, 0, 0],
            ['EMP0002', '2026-11-01', 21, 21, 0, 0, 0],
            ['EMP0003', '2026-11-01', 21, 19, 0, 0, 2],
            ['EMP0004', '2026-11-01', 21, 20, 0, 1, 0],
            ['EMP0005', '2026-11-01', 21, 20, 0, 0, 1],
            ['EMP0006', '2026-11-01', 21, 19, 1, 1, 0],
            ['EMP0007', '2026-11-01', 21, 21, 0, 0, 0],
            ['EMP0008', '2026-11-01', 21, 18, 1, 0, 2],
            ['EMP0009', '2026-11-01', 21, 20, 0, 1, 0],
            ['EMP0010', '2026-11-01', 21, 21, 0, 0, 0],
            // Desember 2026 (working_days = 23)
            ['EMP0001', '2026-12-01', 23, 23, 0, 0, 0],
            ['EMP0002', '2026-12-01', 23, 22, 1, 0, 0],
            ['EMP0003', '2026-12-01', 23, 22, 0, 0, 1],
            ['EMP0004', '2026-12-01', 23, 21, 0, 2, 0],
            ['EMP0005', '2026-12-01', 23, 23, 0, 0, 0],
            ['EMP0006', '2026-12-01', 23, 22, 1, 0, 0],
            ['EMP0007', '2026-12-01', 23, 22, 0, 0, 1],
            ['EMP0008', '2026-12-01', 23, 21, 0, 0, 2],
            ['EMP0009', '2026-12-01', 23, 22, 0, 1, 0],
            ['EMP0010', '2026-12-01', 23, 20, 1, 1, 1],
        ];

        foreach (self::HISTORY as $period => $history) {
            $this->travelTo($history['paid_on'], fn () => $this->saveAttendanceRows($this->historyAttendanceRows($period)));
        }

        $this->saveAttendanceRows($rows);
    }

    /**
     * @return list<array{string, string, int, int, int, int, int}>
     */
    protected function historyAttendanceRows(string $period): array
    {
        $history = self::HISTORY[$period];
        $rows = [];

        foreach (range(1, 10) as $number) {
            $code = sprintf('EMP%04d', $number);
            [$permissionDays, $sickDays, $absentDays] = $history['absences'][$code] ?? [0, 0, 0];
            $presentDays = $history['working_days'] - $permissionDays - $sickDays - $absentDays;

            $rows[] = [$code, $period, $history['working_days'], $presentDays, $permissionDays, $sickDays, $absentDays];
        }

        return $rows;
    }

    /**
     * Tanggal dimundurkan agar waktu input, pengesahan, dan pembayaran riwayat sesuai periodenya.
     */
    protected function travelTo(string $date, Closure $callback): void
    {
        $previousNow = Carbon::getTestNow();

        try {
            Carbon::setTestNow("{$date} 10:00:00");
            $callback();
        } finally {
            Carbon::setTestNow($previousNow);
        }
    }

    /**
     * @param  list<array{string, string, int, int, int, int, int}>  $rows
     */
    protected function saveAttendanceRows(array $rows): void
    {
        $employeeIds = MsEmployee::query()->pluck('id', 'code');

        foreach ($rows as [$code, $period, $workingDays, $presentDays, $permissionDays, $sickDays, $absentDays]) {
            $employeeId = $employeeIds[$code] ?? null;

            if ($employeeId === null) {
                throw new RuntimeException("Karyawan {$code} tidak ditemukan saat seed absensi.");
            }

            DB::transaction(function () use ($employeeId, $period, $workingDays, $presentDays, $permissionDays, $sickDays, $absentDays): void {
                $periodService = app(PayrollPeriodLockService::class);
                $normalized = $periodService->normalizePeriod($period);
                $periodService->lockPeriod($normalized);

                // Reruns never modify approved/paid periods or resurrect intentionally deleted data.
                if ($periodService->isPeriodLocked($normalized)) {
                    return;
                }

                $existing = TransAttendance::withTrashed()
                    ->where('employee_id', $employeeId)
                    ->whereDate('period', $period)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return;
                }

                app(SaveAttendanceService::class)->execute([
                    'employee_id' => $employeeId,
                    'period' => $period,
                    'working_days' => $workingDays,
                    'present_days' => $presentDays,
                    'permission_days' => $permissionDays,
                    'sick_days' => $sickDays,
                    'absent_days' => $absentDays,
                    'notes' => 'Rekap absensi demo',
                ]);
            });
        }
    }

    protected function syncSequence(string $prefix, int $year, int $month, int $minNumber): void
    {
        $sequence = SysCodeSequence::query()->firstOrCreate(
            ['prefix' => $prefix, 'year' => $year, 'month' => $month],
            ['last_number' => $minNumber],
        );

        if ($sequence->last_number < $minNumber) {
            $sequence->update(['last_number' => $minNumber]);
        }
    }

    protected function seedPayrollBatches(): void
    {
        $finance = User::query()->where('email', 'bima@example.test')->first();

        if ($finance === null) {
            throw new RuntimeException('Akun Finance demo (bima@example.test) tidak ditemukan.');
        }

        Auth::setUser($finance);

        $generateService = app(GeneratePayrollService::class);
        $updateDetailService = app(UpdatePayrollDetailService::class);
        $approveService = app(ApprovePayrollService::class);
        $markPaidService = app(MarkPayrollPaidService::class);

        // Riwayat Juni sampai Oktober 2026 — paid
        foreach (self::HISTORY as $period => $history) {
            if (TransPayrollHd::withTrashed()->whereDate('period', $period)->exists()) {
                continue;
            }

            $this->travelTo($history['paid_on'], function () use ($period, $history, $generateService, $updateDetailService, $approveService, $markPaidService): void {
                $header = $generateService->execute([
                    'period' => $period,
                    'notes' => 'Batch penggajian demo '.Carbon::parse($period)->translatedFormat('F Y'),
                ]);

                foreach ($history['bonuses'] as $employeeCode => $bonus) {
                    /** @var TransPayrollDt $detail */
                    $detail = $header->details()->where('employee_code', $employeeCode)->firstOrFail();
                    $updateDetailService->execute($header, $detail, [
                        'bonus' => $bonus,
                        'other_deduction' => '0',
                        'other_deduction_notes' => null,
                        'notes' => 'Bonus kinerja demo',
                    ]);
                }

                $markPaidService->execute($approveService->execute($header->refresh()), $history['paid_on']);
            });
        }

        // 1. November 2026 — paid
        if (! TransPayrollHd::withTrashed()->whereDate('period', '2026-11-01')->exists()) {
            $novHeader = $generateService->execute([
                'period' => '2026-11-01',
                'notes' => 'Batch penggajian demo November 2026',
            ]);

            $novAdjustments = [
                'EMP0003' => [
                    'bonus' => '100000',
                    'other_deduction' => '50000',
                    'other_deduction_notes' => 'Potongan koreksi administrasi demo',
                    'notes' => 'Bonus kinerja demo',
                ],
                'EMP0007' => [
                    'bonus' => '200000',
                    'other_deduction' => '0',
                    'other_deduction_notes' => null,
                    'notes' => 'Bonus kinerja demo',
                ],
                'EMP0009' => [
                    'bonus' => '0',
                    'other_deduction' => '100000',
                    'other_deduction_notes' => 'Potongan koreksi administrasi demo',
                    'notes' => null,
                ],
            ];

            foreach ($novAdjustments as $employeeCode => $adjustment) {
                /** @var TransPayrollDt $detail */
                $detail = $novHeader->details()->where('employee_code', $employeeCode)->firstOrFail();
                $updateDetailService->execute($novHeader, $detail, $adjustment);
            }

            $novHeader = $approveService->execute($novHeader->refresh());
            $markPaidService->execute($novHeader, now()->toDateString());
        }

        // 2. Desember 2026 — draft
        if (! TransPayrollHd::withTrashed()->whereDate('period', '2026-12-01')->exists()) {
            $decHeader = $generateService->execute([
                'period' => '2026-12-01',
                'notes' => 'Batch penggajian demo Desember 2026',
            ]);

            $decAdjustments = [
                'EMP0003' => [
                    'bonus' => '150000',
                    'other_deduction' => '0',
                    'other_deduction_notes' => null,
                    'notes' => 'Bonus kinerja demo',
                ],
                'EMP0007' => [
                    'bonus' => '100000',
                    'other_deduction' => '0',
                    'other_deduction_notes' => null,
                    'notes' => 'Bonus kinerja demo',
                ],
                'EMP0008' => [
                    'bonus' => '0',
                    'other_deduction' => '25000',
                    'other_deduction_notes' => 'Potongan koreksi administrasi demo',
                    'notes' => null,
                ],
            ];

            foreach ($decAdjustments as $employeeCode => $adjustment) {
                /** @var TransPayrollDt $detail */
                $detail = $decHeader->details()->where('employee_code', $employeeCode)->firstOrFail();
                $updateDetailService->execute($decHeader, $detail, $adjustment);
            }
        }
    }

    protected function resolveAdminActor(): User
    {
        $email = trim((string) config('payroll.seed.admin_email', ''));

        $admin = $email !== ''
            ? User::query()->where('email', $email)->first()
            : User::query()->whereKey(1)->first();

        if ($admin === null) {
            throw new RuntimeException('Akun Admin bootstrap tidak ditemukan sebelum menjalankan DemoPayrollSeeder.');
        }

        return $admin;
    }
}
