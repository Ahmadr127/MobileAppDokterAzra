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
        $ketuaKsmRole = $roles->get(UserRole::KetuaKsm->value);

        $doctorAccounts = [];
        $jsonPath = database_path('data/doctors_master.json');

        if (is_file($jsonPath)) {
            $groups = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);
            $usedUsernames = [];

            foreach ($groups as $ksmIndex => $group) {
                $ksmName = mb_substr(trim((string) ($group['ksm'] ?? 'KSM Umum')), 0, 120);
                $entries = [];

                if (!empty($group['ketua'])) {
                    $entries[] = ['name' => (string) $group['ketua'], 'is_chair' => true];
                }
                foreach ($group['anggota'] ?? [] as $memberName) {
                    $entries[] = ['name' => (string) $memberName, 'is_chair' => false];
                }

                foreach ($entries as $memberIndex => $entry) {
                    $fullName = mb_substr(trim($entry['name']), 0, 150);
                    $ksmNum = str_pad((string) ($ksmIndex + 1), 2, '0', STR_PAD_LEFT);
                    $memNum = str_pad((string) ($memberIndex + 1), 2, '0', STR_PAD_LEFT);
                    $doctorCode = "AZ-KSM-{$ksmNum}-{$memNum}";

                    $baseName = trim((string) Str::before($fullName, ','));
                    $cleanName = trim((string) preg_replace('/^(dr\.?\s*drg\.|drg?\.|dr\.|dra\.)\s*/i', '', $baseName));
                    $slugParts = array_values(array_filter(explode('-', Str::slug($cleanName))));

                    $firstPart = $slugParts[0] ?? "dokter{$ksmNum}{$memNum}";
                    $username = mb_substr("dr.{$firstPart}", 0, 50);

                    if (isset($usedUsernames[$username])) {
                        $secondPart = $slugParts[1] ?? "{$ksmNum}{$memNum}";
                        $username = mb_substr("dr.{$firstPart}.{$secondPart}", 0, 50);
                    }
                    if (isset($usedUsernames[$username])) {
                        $username = mb_substr("dr.{$firstPart}.{$ksmNum}{$memNum}", 0, 50);
                    }

                    $usedUsernames[$username] = true;
                    $emailSlug = implode('.', array_slice($slugParts, 0, 2)) ?: "dokter.{$ksmNum}.{$memNum}";

                    $doctorAccounts[] = [
                        'name' => $fullName,
                        'email' => mb_substr("{$emailSlug}.{$ksmNum}{$memNum}", 0, 130) . '@rsazra.co.id',
                        'username' => $username,
                        'doctor_code' => $doctorCode,
                        'specialty' => mb_substr($ksmName, 0, 100),
                        'ksm_name' => $ksmName,
                        'is_ksm_chair' => $entry['is_chair'],
                        'annual_leave_quota' => 12,
                    ];
                }
            }
        }

        $activeUsernames = [];

        foreach ($doctorAccounts as $data) {
            $activeUsernames[] = $data['username'];

            $user = User::withTrashed()->where('username', $data['username'])->first();
            if ($user) {
                if ($user->trashed()) {
                    $user->restore();
                }
                $updateUser = [
                    'name' => $data['name'],
                    'email' => $data['email'],
                ];
                if ($user->sso_id === null) {
                    $updateUser['password'] = $hashedPassword;
                }
                $user->update($updateUser);
            } else {
                $user = User::create([
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'password' => $hashedPassword,
                ]);
            }

            if ($data['is_ksm_chair'] && $ketuaKsmRole) {
                $user->roles()->sync([$ketuaKsmRole->id]);
            } elseif ($doctorRole) {
                $user->roles()->sync([$doctorRole->id]);
            }

            $doctor = Doctor::withTrashed()->where('user_id', $user->id)->first()
                ?? Doctor::withTrashed()->where('doctor_code', $data['doctor_code'])->first();

            if ($doctor) {
                if ($doctor->trashed()) {
                    $doctor->restore();
                }
                $doctor->update([
                    'user_id' => $user->id,
                    'doctor_code' => $data['doctor_code'],
                    'full_name' => $data['name'],
                    'specialty' => $data['specialty'],
                    'ksm_name' => $data['ksm_name'],
                    'is_ksm_chair' => $data['is_ksm_chair'],
                    'annual_leave_quota' => $data['annual_leave_quota'],
                    'is_active' => true,
                ]);
            } else {
                Doctor::create([
                    'user_id' => $user->id,
                    'doctor_code' => $data['doctor_code'],
                    'full_name' => $data['name'],
                    'specialty' => $data['specialty'],
                    'ksm_name' => $data['ksm_name'],
                    'is_ksm_chair' => $data['is_ksm_chair'],
                    'annual_leave_quota' => $data['annual_leave_quota'],
                    'is_active' => true,
                ]);
            }
        }

        // Soft-delete akun dokter lama yang tidak ada di daftar KSM terbaru
        if (!empty($activeUsernames)) {
            $staleDoctors = Doctor::query()
                ->whereHas('user', fn ($q) => $q->whereNotIn('username', $activeUsernames))
                ->get();

            foreach ($staleDoctors as $staleDoctor) {
                $staleDoctor->update(['is_active' => false]);
                $staleDoctor->delete();
                $staleDoctor->user?->delete();
            }
        }

        // Seed akun Admin asli Main SSO agar langsung memiliki role Admin setelah migrate --seed
        // dan otomatis tertaut (First Link K4) saat sso:sync tanpa membuat akun dummy.
        $adminUser = User::withTrashed()
            ->where('username', 'admin')
            ->orWhere('email', 'admin@azra.com')
            ->first();

        if ($adminUser) {
            if ($adminUser->trashed()) {
                $adminUser->restore();
            }
            $adminUpdate = [
                'name' => 'Admin System',
                'nik' => $adminUser->nik ?: '99999002',
                'username' => 'admin',
                'email' => 'admin@azra.com',
            ];
            if ($adminUser->sso_id === null) {
                $adminUpdate['password'] = $hashedPassword;
            }
            $adminUser->update($adminUpdate);
        } else {
            $adminUser = User::create([
                'name' => 'Admin System',
                'nik' => '99999002',
                'username' => 'admin',
                'email' => 'admin@azra.com',
                'password' => $hashedPassword,
            ]);
        }

        $roles->get(UserRole::Admin->value)?->users()->syncWithoutDetaching([$adminUser->id]);
    }
}
