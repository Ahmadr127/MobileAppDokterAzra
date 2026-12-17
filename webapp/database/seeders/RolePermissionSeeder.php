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

        // Bersihkan permission format lama yang sudah tidak ada di enum
        Permission::whereNotIn('name', PermissionName::values())->delete();

        $matrix = [
            UserRole::Doctor->value => [
                PermissionName::PortalDoctor,
                PermissionName::LeaveCreate,
            ],
            UserRole::KetuaKsm->value => [
                PermissionName::PortalDoctor,
                PermissionName::LeaveCreate,
                PermissionName::LeaveApproveKsm,
            ],
            UserRole::Admin->value => [
                PermissionName::DashboardView,
                PermissionName::LeaveView,
                PermissionName::LeaveDelete,
                PermissionName::LeaveReportView,
                PermissionName::WorkflowView,
                PermissionName::WorkflowCreate,
                PermissionName::WorkflowEdit,
                PermissionName::WorkflowDelete,
                PermissionName::JasmedView,
                PermissionName::JasmedCreate,
                PermissionName::JasmedEdit,
                PermissionName::JasmedDelete,
                PermissionName::JasmedVerify,
                PermissionName::JasmedDisburse,
                PermissionName::PatientView,
                PermissionName::PatientCreate,
                PermissionName::PatientEdit,
                PermissionName::PatientDelete,
                PermissionName::VisitView,
                PermissionName::VisitCreate,
                PermissionName::VisitEdit,
                PermissionName::VisitDelete,
                PermissionName::UserView,
                PermissionName::UserCreate,
                PermissionName::UserEdit,
                PermissionName::UserDelete,
                PermissionName::UserRestore,
                PermissionName::RoleView,
                PermissionName::RoleCreate,
                PermissionName::RoleEdit,
                PermissionName::RoleDelete,
                PermissionName::AuditLogView,
            ],
            UserRole::Manajer->value => [
                PermissionName::DashboardView,
                PermissionName::LeaveView,
                PermissionName::LeaveApprove,
                PermissionName::LeaveReportView,
            ],
            UserRole::Direktur->value => [
                PermissionName::DashboardView,
                PermissionName::LeaveView,
                PermissionName::LeaveReportView,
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
