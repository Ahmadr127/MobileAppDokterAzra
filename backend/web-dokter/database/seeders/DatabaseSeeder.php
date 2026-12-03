<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            UserAndDoctorSeeder::class,
            PatientAndVisitSeeder::class,
            JasmedSeeder::class,
            LeaveRequestSeeder::class,
            NotificationSeeder::class,
        ]);
    }
}
