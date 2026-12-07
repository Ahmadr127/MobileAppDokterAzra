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
            [
                'service_date' => $now->copy()->subDay()->toDateString(),
                'service_type' => 'Visite Dokter Spesialis Rawat Inap',
                'patient_label' => 'Ahmad Fauzi (Ruang Marwah)',
                'amount' => 237500.00,
                'status' => 'pending',
                'verified_at' => null,
                'disbursed_at' => null,
            ],
            [
                'service_date' => $now->copy()->subDays(5)->toDateString(),
                'service_type' => 'Tindakan Endoskopi Diagnostik',
                'patient_label' => 'Pasien VIP Shofa',
                'amount' => 1950000.00,
                'status' => 'cair',
                'verified_at' => $now->copy()->subDays(4),
                'disbursed_at' => $now->copy()->subDays(2),
            ],
            [
                'service_date' => $now->copy()->subDays(6)->toDateString(),
                'service_type' => 'Visite Dokter Spesialis Rawat Inap',
                'patient_label' => 'Bambang S (Ruang Shofa)',
                'amount' => 425000.00,
                'status' => 'cair',
                'verified_at' => $now->copy()->subDays(5),
                'disbursed_at' => $now->copy()->subDays(2),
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
