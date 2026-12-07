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
            [
                'category' => 'jasmed',
                'title' => 'Pencairan Jasa Medis Telah Masuk',
                'body' => 'Rekapitulasi jasa medis periode ini telah diverifikasi dan cair sebagian ke rekening RS.',
                'is_read' => false,
            ],
            [
                'category' => 'cuti',
                'title' => 'Pengajuan Cuti Anda Disetujui',
                'body' => 'Pengajuan cuti pelatihan ICU telah disetujui lengkap oleh Manajer dan Direktur RS Azra.',
                'is_read' => true,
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
