<?php

namespace Database\Seeders;

use App\Enums\AutoCodePrefix;
use App\Models\MsEmployee;
use App\Models\MsPosition;
use App\Models\SysCodeSequence;
use App\Models\TransAttendance;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class DemoPayrollSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoPayrollSeeder tidak boleh dijalankan di environment production.');
        }

        $admin = $this->resolveAdminActor();
        Auth::setUser($admin);

        $this->seedPositions();
        $this->seedEmployees();

        $this->call(DemoUserSeeder::class);

        $this->seedAttendances();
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
                    $existing->restore();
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
                    $existing->restore();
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

        $employeeIds = MsEmployee::query()->pluck('id', 'code');

        foreach ($rows as [$code, $period, $workingDays, $presentDays, $permissionDays, $sickDays, $absentDays]) {
            $employeeId = $employeeIds[$code] ?? null;

            if ($employeeId === null) {
                throw new RuntimeException("Karyawan {$code} tidak ditemukan saat seed absensi.");
            }

            $existing = TransAttendance::withTrashed()
                ->where('employee_id', $employeeId)
                ->whereDate('period', $period)
                ->first();

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                continue;
            }

            TransAttendance::query()->create([
                'employee_id' => $employeeId,
                'period' => $period,
                'working_days' => $workingDays,
                'present_days' => $presentDays,
                'permission_days' => $permissionDays,
                'sick_days' => $sickDays,
                'absent_days' => $absentDays,
                'notes' => 'Rekap absensi demo',
            ]);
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
