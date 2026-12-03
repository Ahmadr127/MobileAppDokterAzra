<?php

namespace Database\Seeders;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissionsByName = [];
        foreach (PermissionName::cases() as $perm) {
            $permissionsByName[$perm->value] = Permission::updateOrCreate(
                ['name' => $perm->value],
                [
                    'group' => $perm->group(),
                    'description' => $perm->description(),
                ]
            );
        }

        $matrix = [
            UserRole::Doctor->value => [
                PermissionName::PortalDoctor,
                PermissionName::LeavesCreate,
            ],
            UserRole::Admin->value => [
                PermissionName::DashboardAccess,
                PermissionName::LeavesViewDashboard,
                PermissionName::LeavesManage,
                PermissionName::JasmedManage,
                PermissionName::PatientsManage,
                PermissionName::VisitsManage,
                PermissionName::DoctorsManage,
                PermissionName::UsersManage,
                PermissionName::RolesManage,
            ],
            UserRole::Manajer->value => [
                PermissionName::DashboardAccess,
                PermissionName::LeavesViewDashboard,
                PermissionName::LeavesApproveL1,
            ],
            UserRole::Direktur->value => [
                PermissionName::DashboardAccess,
                PermissionName::LeavesViewDashboard,
                PermissionName::LeavesApproveL2,
            ],
        ];

        foreach (UserRole::cases() as $roleEnum) {
            $role = Role::updateOrCreate(
                ['name' => $roleEnum->value],
                [
                    'display_name' => $roleEnum->displayName(),
                    'description' => $roleEnum->description(),
                ]
            );

            $permissionIds = array_map(
                fn (PermissionName $p) => $permissionsByName[$p->value]->id,
                $matrix[$roleEnum->value]
            );

            $role->permissions()->sync($permissionIds);
        }
    }
}
