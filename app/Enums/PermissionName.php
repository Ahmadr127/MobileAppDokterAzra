<?php

namespace App\Enums;

enum PermissionName: string
{
    case PortalDoctor = 'portal:doctor';

    case DashboardView = 'dashboard:view';

    case LeaveView = 'leave:view';
    case LeaveCreate = 'leave:create';
    case LeaveDelete = 'leave:delete';
    case LeaveApproveManager = 'leave:approve:manager';
    case LeaveApproveDirector = 'leave:approve:director';

    case JasmedView = 'jasmed:view';
    case JasmedCreate = 'jasmed:create';
    case JasmedEdit = 'jasmed:edit';
    case JasmedDelete = 'jasmed:delete';
    case JasmedVerify = 'jasmed:verify';
    case JasmedDisburse = 'jasmed:disburse';

    case PatientView = 'patient:view';
    case PatientCreate = 'patient:create';
    case PatientEdit = 'patient:edit';
    case PatientDelete = 'patient:delete';

    case VisitView = 'visit:view';
    case VisitCreate = 'visit:create';
    case VisitEdit = 'visit:edit';
    case VisitDelete = 'visit:delete';

    case DoctorView = 'doctor:view';
    case DoctorCreate = 'doctor:create';
    case DoctorEdit = 'doctor:edit';
    case DoctorDelete = 'doctor:delete';

    case UserView = 'user:view';
    case UserCreate = 'user:create';
    case UserEdit = 'user:edit';
    case UserDelete = 'user:delete';

    case RoleView = 'role:view';
    case RoleCreate = 'role:create';
    case RoleEdit = 'role:edit';
    case RoleDelete = 'role:delete';

    public function group(): string
    {
        return match ($this) {
            self::PortalDoctor => 'portal',
            self::DashboardView => 'dashboard',
            self::LeaveView,
            self::LeaveCreate,
            self::LeaveDelete,
            self::LeaveApproveManager,
            self::LeaveApproveDirector => 'leave',
            self::JasmedView,
            self::JasmedCreate,
            self::JasmedEdit,
            self::JasmedDelete,
            self::JasmedVerify,
            self::JasmedDisburse => 'jasmed',
            self::PatientView,
            self::PatientCreate,
            self::PatientEdit,
            self::PatientDelete => 'patient',
            self::VisitView,
            self::VisitCreate,
            self::VisitEdit,
            self::VisitDelete => 'visit',
            self::DoctorView,
            self::DoctorCreate,
            self::DoctorEdit,
            self::DoctorDelete => 'doctor',
            self::UserView,
            self::UserCreate,
            self::UserEdit,
            self::UserDelete => 'user',
            self::RoleView,
            self::RoleCreate,
            self::RoleEdit,
            self::RoleDelete => 'role',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::PortalDoctor => 'Akses Portal Dokter (Web & Mobile API v1)',
            self::DashboardView => 'Akses Dashboard Utama (/dashboard)',
            self::LeaveView => 'Melihat daftar, detail, lampiran, dan cetak surat cuti di Dashboard',
            self::LeaveCreate => 'Mengajukan permohonan cuti dokter',
            self::LeaveDelete => 'Menghapus pengajuan cuti berstatus pending',
            self::LeaveApproveManager => 'Menyetujui atau menolak pengajuan cuti Tingkat 1 (Manajer)',
            self::LeaveApproveDirector => 'Menyetujui atau menolak pengajuan cuti Tingkat 2 Final (Direktur)',
            self::JasmedView => 'Melihat daftar Real Bill Jasmed',
            self::JasmedCreate => 'Menambah data Real Bill Jasmed',
            self::JasmedEdit => 'Mengubah data Real Bill Jasmed',
            self::JasmedDelete => 'Menghapus data Real Bill Jasmed',
            self::JasmedVerify => 'Memverifikasi Real Bill Jasmed',
            self::JasmedDisburse => 'Mencairkan Real Bill Jasmed',
            self::PatientView => 'Melihat data master pasien',
            self::PatientCreate => 'Menambah data master pasien',
            self::PatientEdit => 'Mengubah data master pasien',
            self::PatientDelete => 'Menghapus data master pasien',
            self::VisitView => 'Melihat jadwal visite pasien',
            self::VisitCreate => 'Menambah jadwal visite pasien',
            self::VisitEdit => 'Mengubah jadwal visite pasien',
            self::VisitDelete => 'Menghapus jadwal visite pasien',
            self::DoctorView => 'Melihat data klinis dan profil dokter',
            self::DoctorCreate => 'Menambah data klinis dan profil dokter',
            self::DoctorEdit => 'Mengubah data klinis dan profil dokter',
            self::DoctorDelete => 'Menghapus data klinis dan profil dokter',
            self::UserView => 'Melihat daftar akun user',
            self::UserCreate => 'Membuat akun user baru',
            self::UserEdit => 'Mengubah akun user dan penetapan role',
            self::UserDelete => 'Menghapus akun user',
            self::RoleView => 'Melihat daftar role dan permission',
            self::RoleCreate => 'Membuat role baru',
            self::RoleEdit => 'Mengubah role dan penetapan permission',
            self::RoleDelete => 'Menghapus role kustom',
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
