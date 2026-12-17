<?php

namespace App\Enums;

enum UserRole: string
{
    case Doctor = 'doctor';
    case KetuaKsm = 'ketua_ksm';
    case Admin = 'admin';
    case Manajer = 'manajer';
    case Direktur = 'direktur';

    public function displayName(): string
    {
        return match ($this) {
            self::Doctor => 'Dokter',
            self::KetuaKsm => 'Ketua KSM',
            self::Admin => 'Admin',
            self::Manajer => 'Manajer',
            self::Direktur => 'Direktur',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Doctor => 'Akses Portal Dokter (Web & Mobile API v1) dan pengajuan cuti',
            self::KetuaKsm => 'Ketua Kelompok Staf Medis untuk persetujuan cuti anggota KSM',
            self::Admin => 'Mengelola seluruh data operasional RS (Jasmed, Pasien, Jadwal Visite, Dokter, dan data Cuti pending)',
            self::Manajer => 'Persetujuan atau penolakan pengajuan cuti dokter Tingkat 1 (L1)',
            self::Direktur => 'Persetujuan atau penolakan final pengajuan cuti dokter Tingkat 2 (L2)',
        };
    }

    public function defaultHomeRoute(): string
    {
        return in_array($this, [self::Doctor, self::KetuaKsm], true) ? 'home' : 'dashboard.leaves.index';
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
