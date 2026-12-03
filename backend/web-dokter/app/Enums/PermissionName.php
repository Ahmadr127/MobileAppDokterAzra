<?php

namespace App\Enums;

enum PermissionName: string
{
    case PortalDoctor = 'portal.doctor';
    case LeavesCreate = 'leaves.create';
    case DashboardAccess = 'dashboard.access';
    case LeavesViewDashboard = 'leaves.view_dashboard';
    case LeavesManage = 'leaves.manage';
    case LeavesApproveL1 = 'leaves.approve_l1';
    case LeavesApproveL2 = 'leaves.approve_l2';
    case JasmedManage = 'jasmed.manage';
    case PatientsManage = 'patients.manage';
    case VisitsManage = 'visits.manage';
    case DoctorsManage = 'doctors.manage';
    case UsersManage = 'users.manage';
    case RolesManage = 'roles.manage';

    public function group(): string
    {
        return match ($this) {
            self::PortalDoctor => 'portal',
            self::DashboardAccess => 'dashboard',
            self::LeavesCreate,
            self::LeavesViewDashboard,
            self::LeavesManage,
            self::LeavesApproveL1,
            self::LeavesApproveL2 => 'leaves',
            self::JasmedManage => 'jasmed',
            self::PatientsManage => 'patients',
            self::VisitsManage => 'visits',
            self::DoctorsManage => 'doctors',
            self::UsersManage,
            self::RolesManage => 'rbac',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::PortalDoctor => 'Akses Portal Dokter (Web & Mobile API v1)',
            self::LeavesCreate => 'Mengajukan permohonan cuti dokter',
            self::DashboardAccess => 'Akses area Web Dashboard (/dasbor)',
            self::LeavesViewDashboard => 'Melihat daftar pengajuan cuti di Web Dashboard',
            self::LeavesManage => 'Mengubah dan menghapus pengajuan cuti berstatus pending',
            self::LeavesApproveL1 => 'Menyetujui atau menolak pengajuan cuti Tingkat 1 (Manajer)',
            self::LeavesApproveL2 => 'Menyetujui atau menolak pengajuan cuti Tingkat 2 Final (Direktur)',
            self::JasmedManage => 'Mengelola data Real Bill Jasmed (CRUD, verifikasi, pencairan)',
            self::PatientsManage => 'Mengelola data master pasien',
            self::VisitsManage => 'Mengelola jadwal visite pasien',
            self::DoctorsManage => 'Mengelola akun dan profil master dokter',
            self::UsersManage => 'Mengelola akun user dan penetapan role di Web Dashboard',
            self::RolesManage => 'Mengelola role dan penetapan permission di Web Dashboard',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
