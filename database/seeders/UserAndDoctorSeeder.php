<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserAndDoctorSeeder extends Seeder
{
    public function run(): void
    {
        $hashedPassword = Hash::make('rsazra');
        $roles = Role::all()->keyBy('name');
        $doctorRole = $roles->get(UserRole::Doctor->value);

        $doctorAccounts = [
            [
                'name' => 'dr. Budi Santoso, Sp.PD',
                'email' => 'budi.santoso@rsazra.co.id',
                'username' => 'dr.budi',
                'doctor_code' => 'AZ-SP-PD02',
                'specialty' => 'Spesialis Penyakit Dalam',
                'annual_leave_quota' => 12,
            ],
        ];

        $jsonPath = database_path('data/doctors_master.json');
        if (is_file($jsonPath)) {
            $groups = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);
            $tmidFallbackSpecialties = [
                23 => 'Spesialis Rehabilitasi Medik',
                31 => 'Spesialis Bedah Mulut',
            ];
            $usedUsernames = collect($doctorAccounts)->pluck('username')->flip()->all();

            foreach ($groups as $group) {
                $tmid = (int) ($group['tmid'] ?? 0);
                $rawSpecialty = trim((string) ($group['specialist'] ?? ''));
                if ($rawSpecialty === '') {
                    $rawSpecialty = $tmidFallbackSpecialties[$tmid] ?? 'Umum';
                }
                $specialty = mb_substr($rawSpecialty, 0, 100);

                foreach ($group['doctors'] ?? [] as $doc) {
                    $pid = (int) $doc['pid'];
                    $fullName = mb_substr(trim((string) $doc['dokter']), 0, 150);
                    $doctorCode = "AZ-PID-{$pid}";

                    $baseName = trim((string) Str::before($fullName, ','));
                    $cleanName = trim((string) preg_replace('/^(drg?\.|dr\.|dra\.)\s*/i', '', $baseName));
                    $slugParts = array_values(array_filter(explode('-', Str::slug($cleanName))));

                    $firstPart = $slugParts[0] ?? "dokter{$pid}";
                    $username = mb_substr("dr.{$firstPart}", 0, 50);

                    if (isset($usedUsernames[$username])) {
                        $secondPart = $slugParts[1] ?? (string) $pid;
                        $username = mb_substr("dr.{$firstPart}.{$secondPart}", 0, 50);
                    }
                    if (isset($usedUsernames[$username])) {
                        $username = mb_substr("dr.{$firstPart}.{$pid}", 0, 50);
                    }

                    $usedUsernames[$username] = true;
                    $emailSlug = implode('.', array_slice($slugParts, 0, 2)) ?: "dokter.{$pid}";

                    $doctorAccounts[] = [
                        'name' => $fullName,
                        'email' => mb_substr("{$emailSlug}.{$pid}", 0, 130) . '@rsazra.co.id',
                        'username' => $username,
                        'doctor_code' => $doctorCode,
                        'specialty' => $specialty,
                        'annual_leave_quota' => 12,
                    ];
                }
            }
        }

        foreach ($doctorAccounts as $data) {
            $existingDoctor = Doctor::where('doctor_code', $data['doctor_code'])->first();

            if ($existingDoctor && $existingDoctor->user) {
                $user = $existingDoctor->user;
                $user->update([
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'password' => $hashedPassword,
                ]);
            } else {
                $user = User::updateOrCreate(
                    ['username' => $data['username']],
                    [
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'password' => $hashedPassword,
                    ]
                );
            }
                                    
            $doctorRole?->users()->syncWithoutDetaching([$user->id]);

            Doctor::updateOrCreate(
                ['doctor_code' => $data['doctor_code']],
                [
                    'user_id' => $user->id,
                    'full_name' => $data['name'],
                    'specialty' => $data['specialty'],
                    'annual_leave_quota' => $data['annual_leave_quota'],
                    'is_active' => true,
                ]
            );
        }

        $dashboardAccounts = [
            [
                'name' => 'Admin',
                'email' => 'admin@rsazra.co.id',
                'username' => 'admin.azra',
                'role' => UserRole::Admin->value,
            ],
            [
                'name' => 'Siti Rahmawati, S.Psi',
                'email' => 'manajer@rsazra.co.id',
                'username' => 'manajer.azra',
                'role' => UserRole::Manajer->value,
            ],
            [
                'name' => 'dr. H. Hendra Wijaya',
                'email' => 'direktur@rsazra.co.id',
                'username' => 'direktur.azra',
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
