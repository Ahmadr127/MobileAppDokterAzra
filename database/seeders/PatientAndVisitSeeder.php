<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\PatientVisit;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PatientAndVisitSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $primaryDoctor = Doctor::where('doctor_code', 'AZ-SP-PD01')->first();

        $patientRows = [
            [
                'medical_record_no' => 'RM-2024-00129',
                'full_name' => 'Ahmad Fauzi',
                'age_years' => 42,
                'care_type' => 'Rawat Inap',
                'location_label' => 'Ruang Marwah 504 - Bed A',
                'clinical_note' => 'Diabetes Melitus Tipe 2 + Dislipidemia. Cek gula darah pagi.',
                'visit_hour' => [9, 30],
                'visit_status' => 'belum_visit',
                'visited_at' => null,
            ],
            [
                'medical_record_no' => 'RM-0036-0923',
                'full_name' => 'Siti Nurhaliza',
                'age_years' => 35,
                'care_type' => 'Rawat Inap',
                'location_label' => 'Ruang Marwah 505 - Bed B',
                'clinical_note' => 'Dispepsia Sindrom + Dehidrasi Sedang.',
                'visit_hour' => [10, 15],
                'visit_status' => 'belum_visit',
                'visited_at' => null,
            ],
            [
                'medical_record_no' => 'RM-0037-1102',
                'full_name' => 'Bambang Soeprapto',
                'age_years' => 58,
                'care_type' => 'Rawat Inap VIP',
                'location_label' => 'Ruang Shofa 201 - Bed VIP',
                'clinical_note' => 'Hipertensi Grade II + PJK Stabil.',
                'visit_hour' => [11, 0],
                'visit_status' => 'sudah_visit',
                'visited_at' => $now->copy()->setTime(8, 45),
            ],
            [
                'medical_record_no' => 'RM-0038-0412',
                'full_name' => 'Ratna Wulandari',
                'age_years' => 29,
                'care_type' => 'Poli Eksekutif',
                'location_label' => 'Poliklinik Penyakit Dalam',
                'clinical_note' => 'Kontrol rutin tiroid.',
                'visit_hour' => [13, 30],
                'visit_status' => 'belum_visit',
                'visited_at' => null,
            ],
            [
                'medical_record_no' => 'RM-0039-0815',
                'full_name' => 'H. Dedi Suhendar',
                'age_years' => 54,
                'care_type' => 'Rawat Inap',
                'location_label' => 'Ruang Arafah 302 - Bed A',
                'clinical_note' => 'Post PCI Hari ke-2 + Hipertensi Stage 2. Observasi EKG & tanda vital berkala.',
                'visit_hour' => [14, 15],
                'visit_status' => 'belum_visit',
                'visited_at' => null,
            ],
        ];

        foreach ($patientRows as $row) {
            $patient = Patient::updateOrCreate(
                ['medical_record_no' => $row['medical_record_no']],
                [
                    'full_name' => $row['full_name'],
                    'age_years' => $row['age_years'],
                    'care_type' => $row['care_type'],
                    'location_label' => $row['location_label'],
                    'clinical_note' => $row['clinical_note'],
                ]
            );

            if ($primaryDoctor) {
                PatientVisit::updateOrCreate(
                    [
                        'doctor_id' => $primaryDoctor->id,
                        'patient_id' => $patient->id,
                        'visit_date' => $now->toDateString(),
                    ],
                    [
                        'scheduled_at' => $now->copy()->setTime($row['visit_hour'][0], $row['visit_hour'][1]),
                        'visit_status' => $row['visit_status'],
                        'visited_at' => $row['visited_at'],
                    ]
                );
            }
        }
    }
}
