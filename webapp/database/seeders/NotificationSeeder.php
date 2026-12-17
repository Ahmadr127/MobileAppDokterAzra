<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Notification;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $doctor = Doctor::where('doctor_code', 'AZ-SP-PD01')->first();
        if (!$doctor) {
            return;
        }

        $notifications = [
            [
                'category' => 'visit',
                'title' => 'Jadwal Visite Pasien: Ahmad Fauzi',
                'body' => 'Pasien Ruang Marwah 504 - Bed A memerlukan cek hasil lab GDS pagi ini.',
                'is_read' => false,
            ],
        ];

        foreach ($notifications as $notif) {
            Notification::updateOrCreate(
                [
                    'user_id' => $doctor->user_id,
                    'category' => $notif['category'],
                    'title' => $notif['title'],
                ],
                [
                    'body' => $notif['body'],
                    'is_read' => $notif['is_read'],
                ]
            );
        }
    }
}
