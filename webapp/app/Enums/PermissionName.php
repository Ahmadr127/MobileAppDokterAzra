<?php

namespace App\Enums;

enum PermissionName: string
{
    case PortalDoctor = 'portal:doctor';

    case DashboardView = 'dashboard:view';

    case LeaveView = 'leave:view';
    case LeaveCreate = 'leave:create';
    case LeaveDelete = 'leave:delete';
    case LeaveApprove = 'leave:approve';
    case LeaveApproveKsm = 'leave:approve_ksm';
    case LeaveReportView = 'leave:report';

    case WorkflowView = 'workflow:view';
    case WorkflowCreate = 'workflow:create';
    case WorkflowEdit = 'workflow:edit';
    case WorkflowDelete = 'workflow:delete';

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

    case UserView = 'user:view';
    case UserCreate = 'user:create';
    case UserEdit = 'user:edit';
    case UserDelete = 'user:delete';
    case UserRestore = 'user:restore';

    case RoleView = 'role:view';
    case RoleCreate = 'role:create';
    case RoleEdit = 'role:edit';
    case RoleDelete = 'role:delete';

    case AuditLogView = 'audit_log:view';

    public function group(): string
    {
        return match ($this) {
            self::PortalDoctor => 'portal',
            self::DashboardView => 'dashboard',
            self::LeaveView,
            self::LeaveCreate,
            self::LeaveDelete,
            self::LeaveApprove => 'leave',
            self::LeaveApproveKsm => 'ksm',
            self::LeaveReportView => 'laporan_cuti',
            self::WorkflowView,
            self::WorkflowCreate,
            self::WorkflowEdit,
            self::WorkflowDelete => 'workflow',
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
            self::UserView,
            self::UserCreate,
            self::UserEdit,
            self::UserDelete,
            self::UserRestore => 'user',
            self::RoleView,
            self::RoleCreate,
            self::RoleEdit,
            self::RoleDelete => 'role',
            self::AuditLogView => 'audit_log',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::PortalDoctor => 'Akses Portal Dokter (Mobile View Web)',
            self::DashboardView => 'Akses Dashboard Utama (/dashboard)',
            self::LeaveView => 'Melihat daftar, detail, lampiran, dan cetak surat cuti di Dashboard',
            self::LeaveCreate => 'Mengajukan permohonan cuti dokter',
            self::LeaveDelete => 'Menghapus data pengajuan cuti dokter',
            self::LeaveApprove => 'Menyetujui atau menolak pengajuan cuti sesuai langkah workflow aktif',
            self::LeaveApproveKsm => 'Menyetujui atau menolak pengajuan cuti dokter anggota KSM (khusus Ketua KSM)',
            self::LeaveReportView => 'Akses halaman Laporan Cuti Dokter per periode',
            self::WorkflowView => 'Melihat daftar dan detail workflow approval cuti',
            self::WorkflowCreate => 'Membuat template workflow approval baru',
            self::WorkflowEdit => 'Mengubah langkah dan pengaturan default workflow approval',
            self::WorkflowDelete => 'Menghapus template workflow approval non-default',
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
            self::UserView => 'Melihat daftar akun user dan profil dokter',
            self::UserCreate => 'Membuat akun user baru',
            self::UserEdit => 'Mengubah akun user dan penetapan role',
            self::UserDelete => 'Menghapus akun user',
            self::UserRestore => 'Memulihkan akun user yang sudah dihapus (soft delete)',
            self::RoleView => 'Melihat daftar role dan permission',
            self::RoleCreate => 'Membuat role baru',
            self::RoleEdit => 'Mengubah role dan penetapan permission',
            self::RoleDelete => 'Menghapus role kustom',
            self::AuditLogView => 'Melihat riwayat Audit Log aktivitas sistem',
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
