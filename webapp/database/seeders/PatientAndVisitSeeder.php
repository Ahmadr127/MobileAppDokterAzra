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
                'clinical_note' => 'Diabetes Melitus Tipe.',
                'visit_hour' => [9, 30],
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
