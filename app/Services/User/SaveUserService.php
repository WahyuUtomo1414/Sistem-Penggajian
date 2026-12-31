<?php

namespace App\Services\User;

use App\Enums\RoleName;
use App\Models\MsEmployee;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SaveUserService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?User $user = null): User
    {
        if ($user === null) {
            Gate::authorize('create', User::class);
        } else {
            Gate::authorize('update', $user);
        }

        Gate::authorize('assignRole', User::class);

        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $roleValue = (string) ($data['role'] ?? '');
        $role = RoleName::tryFrom($roleValue);
        $employeeId = ! empty($data['employee_id']) ? (int) $data['employee_id'] : null;
        $active = (bool) ($data['active'] ?? true);
        $password = isset($data['password']) ? (string) $data['password'] : '';

        $errors = [];

        if ($name === '') {
            $errors['name'] = ['Nama Pengguna wajib diisi.'];
        }

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = ['Alamat Email harus berupa format email yang valid.'];
        }

        if ($role === null) {
            $errors['role'] = ['Peran harus dipilih dari daftar yang tersedia.'];
        }

        if ($user === null && trim($password) === '') {
            $errors['password'] = ['Kata Sandi wajib diisi untuk akun baru.'];
        } elseif (trim($password) !== '' && strlen($password) < 8) {
            $errors['password'] = ['Kata Sandi minimal terdiri dari 8 karakter.'];
        }

        if ($role === RoleName::Employee && $employeeId === null) {
            $errors['employee_id'] = ['Akun dengan peran Karyawan wajib dihubungkan ke data karyawan.'];
        }

        if ($employeeId !== null && ! MsEmployee::query()->whereKey($employeeId)->exists()) {
            $errors['employee_id'] = ['Data karyawan yang dipilih tidak ditemukan.'];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($user, $name, $email, $role, $employeeId, $active, $password): User {
            $emailExists = User::query()
                ->where('email', $email)
                ->when($user !== null, fn ($query) => $query->whereKeyNot($user->getKey()))
                ->exists();

            if ($emailExists) {
                throw ValidationException::withMessages([
                    'email' => ['Alamat Email sudah digunakan oleh akun lain.'],
                ]);
            }

            if ($employeeId !== null) {
                $employeeTaken = User::query()
                    ->where('employee_id', $employeeId)
                    ->when($user !== null, fn ($query) => $query->whereKeyNot($user->getKey()))
                    ->exists();

                if ($employeeTaken) {
                    throw ValidationException::withMessages([
                        'employee_id' => ['Karyawan tersebut sudah terhubung dengan akun lain.'],
                    ]);
                }
            }

            if ($user !== null) {
                $locked = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
                $previousRole = $locked->primaryRole()?->value;
                $previousActive = (bool) $locked->active;

                $isRemovingActiveAdmin = $previousRole === RoleName::Admin->value
                    && $previousActive
                    && (! $active || $role !== RoleName::Admin);

                if ($isRemovingActiveAdmin) {
                    $otherActiveAdmins = User::query()
                        ->where('active', true)
                        ->whereKeyNot($locked->getKey())
                        ->whereHas('roles', fn ($query) => $query->where('name', RoleName::Admin->value))
                        ->lockForUpdate()
                        ->count();

                    if ($otherActiveAdmins === 0) {
                        throw new DomainException('Tidak dapat menonaktifkan atau mengubah peran Admin aktif terakhir.');
                    }
                }

                $updatePayload = [
                    'name' => $name,
                    'email' => $email,
                    'employee_id' => $employeeId,
                    'active' => $active,
                ];

                if (trim($password) !== '') {
                    $updatePayload['password'] = $password;
                }

                $locked->update($updatePayload);
                $locked->syncRoles([$role->value]);

                activity('user')
                    ->causedBy(Auth::user())
                    ->performedOn($locked)
                    ->withProperties([
                        'email' => $locked->email,
                        'role_before' => $previousRole,
                        'role_after' => $role->value,
                        'active_before' => $previousActive,
                        'active_after' => $active,
                        'employee_id' => $employeeId,
                    ])
                    ->log('Data akun pengguna diperbarui');

                return $locked->refresh();
            }

            $created = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'employee_id' => $employeeId,
                'active' => $active,
            ]);

            $created->syncRoles([$role->value]);

            activity('user')
                ->causedBy(Auth::user())
                ->performedOn($created)
                ->withProperties([
                    'email' => $created->email,
                    'role' => $role->value,
                    'active' => $active,
                    'employee_id' => $employeeId,
                ])
                ->log('Akun pengguna baru dibuat');

            return $created->refresh();
        }, attempts: 3);
    }
}
