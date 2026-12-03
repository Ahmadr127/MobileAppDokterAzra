<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\DoctorSetting;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserAndDoctorSeeder extends Seeder
{
    public function run(): void
    {
        $hashedPassword = Hash::make('password123');
        $roles = Role::all()->keyBy('name');

        $doctorAccounts = [
            [
                'name' => 'dr. Andi Pratama, Sp.PD',
                'email' => 'andi.pratama@rsazra.co.id',
                'username' => 'dr_andi',
                'doctor_code' => 'AZ-SP-PD01',
                'specialty' => 'Spesialis Penyakit Dalam',
                'annual_leave_quota' => 9,
            ],
            [
                'name' => 'dr. Budi Santoso, Sp.PD',
                'email' => 'budi.santoso@rsazra.co.id',
                'username' => 'dr_budi',
                'doctor_code' => 'AZ-SP-PD02',
                'specialty' => 'Spesialis Penyakit Dalam',
                'annual_leave_quota' => 12,
            ],
            [
                'name' => 'dr. Citra Dewi, Sp.PD',
                'email' => 'citra.dewi@rsazra.co.id',
                'username' => 'dr_citra',
                'doctor_code' => 'AZ-SP-PD03',
                'specialty' => 'Spesialis Penyakit Dalam',
                'annual_leave_quota' => 10,
            ],
            [
                'name' => 'dr. Riko Kusuma, Sp.A',
                'email' => 'riko.kusuma@rsazra.co.id',
                'username' => 'dr_riko',
                'doctor_code' => 'AZ-SP-A01',
                'specialty' => 'Spesialis Anak',
                'annual_leave_quota' => 12,
            ],
        ];

        $doctorRole = $roles->get(UserRole::Doctor->value);

        foreach ($doctorAccounts as $data) {
            $user = User::updateOrCreate(
                ['username' => $data['username']],
                [
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $hashedPassword,
                ]
            );

            $doctorRole?->users()->syncWithoutDetaching([$user->id]);

            $doctor = Doctor::updateOrCreate(
                ['doctor_code' => $data['doctor_code']],
                [
                    'user_id' => $user->id,
                    'full_name' => $data['name'],
                    'specialty' => $data['specialty'],
                    'annual_leave_quota' => $data['annual_leave_quota'],
                    'is_active' => true,
                ]
            );

            DoctorSetting::updateOrCreate(
                ['doctor_id' => $doctor->id],
                [
                    'notifications_enabled' => true,
                    'font_scale' => 'normal',
                    'reminder_lead_minutes' => 30,
                    'hide_jasmed_amount' => false,
                    'reminder_sound_enabled' => true,
                ]
            );
        }

        $dashboardAccounts = [
            [
                'name' => 'Admin Operasional RS Azra',
                'email' => 'admin@rsazra.co.id',
                'username' => 'admin_azra',
                'role' => UserRole::Admin->value,
            ],
            [
                'name' => 'Siti Rahmawati, S.Psi (Manajer)',
                'email' => 'manajer@rsazra.co.id',
                'username' => 'manajer_azra',
                'role' => UserRole::Manajer->value,
            ],
            [
                'name' => 'dr. H. Hendra Wijaya, MARS (Direktur)',
                'email' => 'direktur@rsazra.co.id',
                'username' => 'direktur_azra',
                'role' => UserRole::Direktur->value,
            ],
        ];

        foreach ($dashboardAccounts as $staff) {
            $user = User::updateOrCreate(
                ['username' => $staff['username']],
                [
                    'name' => $staff['name'],
                    'email' => $staff['email'],
                    'password' => $hashedPassword,
                ]
            );

            $roles->get($staff['role'])?->users()->syncWithoutDetaching([$user->id]);
        }
    }
}
