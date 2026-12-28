<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $map = [
            Role::HR => [
                ...Permission::employee(),
                ...Permission::department(),
                ...Permission::designation(),
                ...Permission::attendanceCorrection(),
                ...Permission::leaveRequest(),
            ],
            Role::MANAGER => [
                Permission::ATTENDANCE_CORRECTION_VIEW,
                Permission::ATTENDANCE_CORRECTION_UPDATE,
                Permission::LEAVE_REQUEST_VIEW,
                Permission::LEAVE_REQUEST_CREATE,
                Permission::LEAVE_REQUEST_CANCEL,
                Permission::LEAVE_REQUEST_REVIEW,
            ],
            Role::EMPLOYEE => [
                Permission::LEAVE_REQUEST_VIEW,
                Permission::LEAVE_REQUEST_CREATE,
                Permission::LEAVE_REQUEST_CANCEL,
            ],
        ];

        foreach ($map as $roleName => $permissionNames) {
            $role = Role::where('name', $roleName)->firstOrFail();
            $ids = Permission::whereIn('name', $permissionNames)->pluck('id');

            $role->permissions()->syncWithoutDetaching($ids);
        }
    }
}
