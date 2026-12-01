<?php

namespace Database\Seeders;

use App\Enums\PayrollStatus;
use App\Models\MsStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class StatusSeeder extends Seeder
{
    public function run(): void
    {
        $actor = $this->resolveBootstrapAdmin();
        Auth::setUser($actor);

        foreach (PayrollStatus::cases() as $status) {
            $existing = MsStatus::withTrashed()
                ->where('type', PayrollStatus::TYPE)
                ->where('code', $status->value)
                ->first();

            if ($existing !== null) {
                if ($existing->trashed()) {
                    $existing->restore();
                }

                $existing->update([
                    'name' => $status->label(),
                    'active' => true,
                ]);

                continue;
            }

            MsStatus::query()->create([
                'type' => PayrollStatus::TYPE,
                'code' => $status->value,
                'name' => $status->label(),
                'active' => true,
            ]);
        }
    }

    protected function resolveBootstrapAdmin(): User
    {
        $email = trim((string) config('payroll.seed.admin_email', ''));

        $actor = $email !== ''
            ? User::query()->where('email', $email)->first()
            : User::query()->whereKey(1)->first();

        if ($actor === null) {
            throw new RuntimeException('Akun Admin bootstrap tidak ditemukan sebelum menjalankan StatusSeeder.');
        }

        return $actor;
    }
}
