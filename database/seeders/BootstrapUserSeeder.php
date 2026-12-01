<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class BootstrapUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = trim((string) config('payroll.seed.admin_name', 'Alya Pratama'));
        $email = trim((string) config('payroll.seed.admin_email', ''));
        $password = (string) config('payroll.seed.admin_password', '');

        if ($email === '') {
            throw new RuntimeException('Konfigurasi SEED_ADMIN_EMAIL wajib diisi sebelum menjalankan BootstrapUserSeeder.');
        }

        $existing = User::query()->where('email', $email)->first();

        if ($existing !== null) {
            return;
        }

        if ($password === '') {
            throw new RuntimeException('Konfigurasi SEED_ADMIN_PASSWORD wajib diisi untuk membuat akun Admin bootstrap.');
        }

        User::query()->create([
            'name' => $name !== '' ? $name : 'Administrator',
            'email' => $email,
            'password' => $password,
            'active' => true,
        ]);
    }
}
