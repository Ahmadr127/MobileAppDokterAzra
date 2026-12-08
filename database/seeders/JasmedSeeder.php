<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\JasmedItem;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class JasmedSeeder extends Seeder
{
    public function run(): void
    {
        $doctor = Doctor::where('doctor_code', 'AZ-SP-PD01')->first();
        if (!$doctor) {
            return;
        }

        $now = Carbon::now();
        $periodKey = $now->format('Y-m');

        $items = [
            [
                'service_date' => $now->copy()->subDays(2)->toDateString(),
                'service_type' => 'Konsultasi Spesialis Poliklinik Reguler',
                'patient_label' => 'Pasien RM-0035-0412',
                'amount' => 190000.00,
                'status' => 'terverifikasi',
                'verified_at' => $now->copy()->subDay(),
                'disbursed_at' => null,
            ],
        ];

        foreach ($items as $item) {
            JasmedItem::updateOrCreate(
                [
                    'doctor_id' => $doctor->id,
                    'period_key' => $periodKey,
                    'service_type' => $item['service_type'],
                    'patient_label' => $item['patient_label'],
                ],
                array_merge($item, ['synced_at' => $now])
            );
        }
    }
}
