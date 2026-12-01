<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissionsByRole = [
            RoleName::Admin->value => [
                'ViewAny:User',
                'View:User',
                'Create:User',
                'Update:User',
                'AssignRole:User',
                'ViewAny:MsPosition',
                'View:MsPosition',
                'Create:MsPosition',
                'Update:MsPosition',
                'Delete:MsPosition',
                'Restore:MsPosition',
                'ViewAny:MsEmployee',
                'View:MsEmployee',
                'Create:MsEmployee',
                'Update:MsEmployee',
                'Delete:MsEmployee',
                'Restore:MsEmployee',
                'ViewAny:TransAttendance',
                'View:TransAttendance',
                'Create:TransAttendance',
                'Update:TransAttendance',
                'Delete:TransAttendance',
                'Restore:TransAttendance',
                'Access:ActivityLog',
            ],
            RoleName::Finance->value => [
                'ViewAny:MsPosition',
                'View:MsPosition',
                'ViewAny:MsEmployee',
                'View:MsEmployee',
                'ViewAny:TransAttendance',
                'View:TransAttendance',
                'ViewAny:TransPayrollHd',
                'View:TransPayrollHd',
                'Generate:TransPayrollHd',
                'Recalculate:TransPayrollHd',
                'UpdateDetail:TransPayrollHd',
                'Approve:TransPayrollHd',
                'ReturnToDraft:TransPayrollHd',
                'MarkPaid:TransPayrollHd',
                'Delete:TransPayrollHd',
                'Restore:TransPayrollHd',
                'Download:TransPayrollDt',
                'Access:MyPayslips',
                'Access:PayrollReport',
                'Access:ActivityLog',
            ],
            RoleName::Employee->value => [
                'Access:MyPayslips',
            ],
        ];

        $allPermissions = collect($permissionsByRole)->flatten()->unique()->values();

        foreach ($allPermissions as $permissionName) {
            Permission::findOrCreate($permissionName, 'web');
        }

        foreach ($permissionsByRole as $roleValue => $permissions) {
            $role = Role::findOrCreate($roleValue, 'web');
            $role->syncPermissions($permissions);
        }

        $bootstrapEmail = trim((string) config('payroll.seed.admin_email', ''));

        if ($bootstrapEmail !== '') {
            $bootstrapUser = User::query()->where('email', $bootstrapEmail)->first();

            if ($bootstrapUser !== null && $bootstrapUser->roles()->count() === 0) {
                $bootstrapUser->syncRoles([RoleName::Admin->value]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
