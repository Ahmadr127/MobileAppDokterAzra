<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DoctorJsonSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/doctors_master.json');
        if (!is_file($path)) {
            $this->command?->error("File tidak ditemukan: {$path}");
            return;
        }

        $groups = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        $doctorRole = Role::where('name', UserRole::Doctor->value)->firstOrFail();
        $hashedPassword = Hash::make('password123');

        $tmidFallbackSpecialties = [
            23 => 'Spesialis Rehabilitasi Medik',
            31 => 'Spesialis Bedah Mulut',
        ];

        $insertedCount = 0;

        DB::transaction(function () use ($groups, $doctorRole, $hashedPassword, $tmidFallbackSpecialties, &$insertedCount) {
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

                    $existingDoctor = Doctor::where('doctor_code', $doctorCode)->first();
                    if ($existingDoctor) {
                        $existingDoctor->update([
                            'full_name' => $fullName,
                            'specialty' => $specialty,
                        ]);
                        if ($existingDoctor->user) {
                            $doctorRole->users()->syncWithoutDetaching([$existingDoctor->user->id]);
                        }
                        $insertedCount++;
                        continue;
                    }

                    $baseName = trim((string) Str::before($fullName, ','));
                    $slug = Str::slug($baseName, '_');
                    if ($slug === '') {
                        $slug = "dokter_{$pid}";
                    }

                    $username = mb_substr("dr_{$slug}", 0, 40);
                    if (User::where('username', $username)->exists()) {
                        $username = mb_substr("dr_{$slug}", 0, 38) . "_{$pid}";
                    }

                    $emailSlug = str_replace('_', '.', $slug);
                    $email = mb_substr("{$emailSlug}.{$pid}", 0, 130) . '@rsazra.co.id';

                    $user = User::create([
                        'name' => $fullName,
                        'username' => $username,
                        'email' => $email,
                        'password' => $hashedPassword,
                    ]);

                    $doctorRole->users()->syncWithoutDetaching([$user->id]);

                    Doctor::create([
                        'user_id' => $user->id,
                        'doctor_code' => $doctorCode,
                        'full_name' => $fullName,
                        'specialty' => $specialty,
                        'annual_leave_quota' => 12,
                        'is_active' => true,
                    ]);

                    $insertedCount++;
                }
            }
        });

        $this->command?->info("DoctorJsonSeeder selesai memproses {$insertedCount} data dokter.");
    }
}
