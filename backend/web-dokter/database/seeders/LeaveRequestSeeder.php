<?php

namespace Database\Seeders;

use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class LeaveRequestSeeder extends Seeder
{
    public function run(): void
    {
        $doctor1 = Doctor::where('doctor_code', 'AZ-SP-PD01')->first();
        $doctor2 = Doctor::where('doctor_code', 'AZ-SP-PD02')->first();
        $doctor3 = Doctor::where('doctor_code', 'AZ-SP-PD03')->first();
        $manajer = User::where('username', 'manajer_azra')->first();
        $direktur = User::where('username', 'direktur_azra')->first();

        if (!$doctor1 || !$doctor2 || !$doctor3) {
            return;
        }

        $now = Carbon::now();

        $scenarios = [
            // 1. Menunggu Persetujuan Manajer (L1)
            [
                'match' => [
                    'doctor_id' => $doctor1->id,
                    'custom_leave_reason' => 'Seminar Nasional Endokrinologi Klinis 2026',
                ],
                'values' => [
                    'leave_reason_category' => 'seminar',
                    'start_date' => $now->copy()->addDays(7)->toDateString(),
                    'end_date' => $now->copy()->addDays(8)->toDateString(),
                    'duration_days' => 2,
                    'poli_replacement_doctor_id' => $doctor2->id,
                    'igd_visite_replacement_doctor_id' => $doctor3->id,
                    'status' => 'pending',
                    'approval_stage' => 'level_1_review',
                    'level_1_approved_by' => null,
                    'level_1_approved_at' => null,
                    'level_2_approved_by' => null,
                    'level_2_approved_at' => null,
                    'reviewer_note' => 'Menunggu tinjauan Tingkat 1 oleh Manajer RS Azra.',
                    'submitted_at' => $now->copy()->subDay(),
                    'reviewed_at' => null,
                ],
            ],
            // 2. Sudah disetujui Manajer (L1) — Menunggu Persetujuan Final Direktur (L2)
            [
                'match' => [
                    'doctor_id' => $doctor2->id,
                    'custom_leave_reason' => 'Workshop Kardiologi Intervensi Jakarta',
                ],
                'values' => [
                    'leave_reason_category' => 'pendidikan',
                    'start_date' => $now->copy()->addDays(12)->toDateString(),
                    'end_date' => $now->copy()->addDays(14)->toDateString(),
                    'duration_days' => 3,
                    'poli_replacement_doctor_id' => $doctor1->id,
                    'igd_visite_replacement_doctor_id' => $doctor3->id,
                    'status' => 'pending',
                    'approval_stage' => 'level_2_review',
                    'level_1_approved_by' => $manajer?->id,
                    'level_1_approved_at' => $now->copy()->subHours(6),
                    'level_2_approved_by' => null,
                    'level_2_approved_at' => null,
                    'reviewer_note' => 'Disetujui Manajer (L1). Menunggu persetujuan final Direktur (L2).',
                    'submitted_at' => $now->copy()->subDays(2),
                    'reviewed_at' => null,
                ],
            ],
            // 3. Disetujui Final oleh Manajer (L1) & Direktur (L2)
            [
                'match' => [
                    'doctor_id' => $doctor1->id,
                    'custom_leave_reason' => 'Pelatihan Penanganan Kritis ICU RS Kemenkes',
                ],
                'values' => [
                    'leave_reason_category' => 'seminar',
                    'start_date' => $now->copy()->subDays(10)->toDateString(),
                    'end_date' => $now->copy()->subDays(8)->toDateString(),
                    'duration_days' => 3,
                    'poli_replacement_doctor_id' => $doctor2->id,
                    'igd_visite_replacement_doctor_id' => $doctor3->id,
                    'status' => 'disetujui',
                    'approval_stage' => 'completed',
                    'level_1_approved_by' => $manajer?->id,
                    'level_1_approved_at' => $now->copy()->subDays(12),
                    'level_2_approved_by' => $direktur?->id,
                    'level_2_approved_at' => $now->copy()->subDays(11),
                    'reviewer_note' => 'Disetujui lengkap oleh Manajer (L1) dan Direktur (L2) RS Azra.',
                    'submitted_at' => $now->copy()->subDays(15),
                    'reviewed_at' => $now->copy()->subDays(11),
                ],
            ],
        ];

        foreach ($scenarios as $scenario) {
            LeaveRequest::updateOrCreate($scenario['match'], $scenario['values']);
        }
    }
}
