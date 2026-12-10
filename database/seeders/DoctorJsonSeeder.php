<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DoctorJsonSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserAndDoctorSeeder::class);
    }
}
