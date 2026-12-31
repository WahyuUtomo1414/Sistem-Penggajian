<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\MsEmployee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoUserSeeder tidak boleh dijalankan di environment production.');
        }

        $demoPassword = (string) config('payroll.seed.demo_password', '');
        $bootstrapEmail = trim((string) config('payroll.seed.admin_email', ''));

        $demoUsers = [
            ['employee_code' => 'EMP0001', 'email' => 'alya@bintangmandiricendrawasih.co.id', 'role' => RoleName::Admin->value],
            ['employee_code' => 'EMP0002', 'email' => 'bima@bintangmandiricendrawasih.co.id', 'role' => RoleName::Finance->value],
            ['employee_code' => 'EMP0003', 'email' => 'citra@bintangmandiricendrawasih.co.id', 'role' => RoleName::Employee->value],
            ['employee_code' => 'EMP0004', 'email' => 'dimas@bintangmandiricendrawasih.co.id', 'role' => RoleName::Employee->value],
            ['employee_code' => 'EMP0005', 'email' => 'eka@bintangmandiricendrawasih.co.id', 'role' => RoleName::Employee->value],
            ['employee_code' => 'EMP0006', 'email' => 'farhan@bintangmandiricendrawasih.co.id', 'role' => RoleName::Employee->value],
            ['employee_code' => 'EMP0007', 'email' => 'gita@bintangmandiricendrawasih.co.id', 'role' => RoleName::Employee->value],
            ['employee_code' => 'EMP0008', 'email' => 'hadi@bintangmandiricendrawasih.co.id', 'role' => RoleName::Employee->value],
            ['employee_code' => 'EMP0009', 'email' => 'intan@bintangmandiricendrawasih.co.id', 'role' => RoleName::Employee->value],
            ['employee_code' => 'EMP0010', 'email' => 'joko@bintangmandiricendrawasih.co.id', 'role' => RoleName::Employee->value],
        ];

        $actor = Auth::user();

        foreach ($demoUsers as $row) {
            $role = RoleName::tryFrom($row['role']);

            if ($role === null) {
                throw new RuntimeException("Role demo tidak dikenali: {$row['role']}");
            }

            $employee = MsEmployee::query()->where('code', $row['employee_code'])->first();

            if ($employee === null) {
                throw new RuntimeException("Karyawan demo {$row['employee_code']} belum tersedia.");
            }

            $existingByEmail = User::query()->where('email', $row['email'])->first();

            if ($existingByEmail !== null) {
                if ($existingByEmail->employee_id === null && $row['email'] === $bootstrapEmail) {
                    $existingByEmail->update([
                        'name' => $employee->name,
                        'employee_id' => $employee->id,
                    ]);

                    activity('user')
                        ->causedBy($actor)
                        ->performedOn($existingByEmail)
                        ->withProperties([
                            'employee_id' => $employee->id,
                            'role' => $role->value,
                        ])
                        ->log('Akun bootstrap Admin dihubungkan ke data karyawan');

                    continue;
                }

                if ((int) $existingByEmail->employee_id !== (int) $employee->id) {
                    throw new RuntimeException(
                        "Konflik akun demo: email {$row['email']} sudah terhubung ke karyawan lain."
                    );
                }

                continue;
            }

            $existingByEmployee = User::query()->where('employee_id', $employee->id)->first();

            if ($existingByEmployee !== null) {
                throw new RuntimeException(
                    "Konflik akun demo: karyawan {$row['employee_code']} sudah terhubung ke akun lain ({$existingByEmployee->email})."
                );
            }

            if ($demoPassword === '') {
                throw new RuntimeException('Konfigurasi SEED_DEMO_PASSWORD wajib diisi untuk membuat akun demo.');
            }

            $user = User::query()->create([
                'name' => $employee->name,
                'email' => $row['email'],
                'password' => $demoPassword,
                'employee_id' => $employee->id,
                'active' => true,
            ]);

            $user->syncRoles([$role->value]);

            activity('user')
                ->causedBy($actor)
                ->performedOn($user)
                ->withProperties([
                    'employee_id' => $employee->id,
                    'role' => $role->value,
                    'active' => true,
                ])
                ->log('Akun pengguna dibuat');
        }
    }
}
