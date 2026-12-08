<?php

namespace Database\Seeders;

use App\Models\ApprovalWorkflow;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApproval;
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
        $workflow = ApprovalWorkflow::with('steps')
            ->where('is_default', true)
            ->first();

        if (!$doctor1 || !$doctor2 || !$doctor3 || !$workflow || $workflow->steps->count() < 2) {
            return;
        }

        $step1 = $workflow->steps->firstWhere('step_order', 1);
        $step2 = $workflow->steps->firstWhere('step_order', 2);
        $now = Carbon::now();

        $scenarios = [
            // 1. Menunggu Persetujuan Step 1 (Manajer)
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
                    'workflow_id' => $workflow->id,
                    'status' => 'pending',
                    'current_step_order' => 1,
                    'rejected_by' => null,
                    'reviewer_note' => null,
                    'submitted_at' => $now->copy()->subDay(),
                    'reviewed_at' => null,
                ],
                'approvals' => [
                    [
                        'step' => $step1,
                        'status' => LeaveRequestApproval::STATUS_PENDING,
                        'acted_by' => null,
                        'acted_at' => null,
                    ],
                    [
                        'step' => $step2,
                        'status' => LeaveRequestApproval::STATUS_PENDING,
                        'acted_by' => null,
                        'acted_at' => null,
                    ],
                ],
            ],
            // 2. Step 1 Disetujui (Manajer) — Menunggu Step 2 (Direktur)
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
                    'workflow_id' => $workflow->id,
                    'status' => 'pending',
                    'current_step_order' => 2,
                    'rejected_by' => null,
                    'reviewer_note' => null,
                    'submitted_at' => $now->copy()->subDays(2),
                    'reviewed_at' => null,
                ],
                'approvals' => [
                    [
                        'step' => $step1,
                        'status' => LeaveRequestApproval::STATUS_APPROVED,
                        'acted_by' => $manajer?->id,
                        'acted_at' => $now->copy()->subHours(6),
                    ],
                    [
                        'step' => $step2,
                        'status' => LeaveRequestApproval::STATUS_PENDING,
                        'acted_by' => null,
                        'acted_at' => null,
                    ],
                ],
            ],
            // 3. Disetujui Final (Step 1 Manajer & Step 2 Direktur)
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
                    'workflow_id' => $workflow->id,
                    'status' => 'disetujui',
                    'current_step_order' => null,
                    'rejected_by' => null,
                    'reviewer_note' => null,
                    'submitted_at' => $now->copy()->subDays(15),
                    'reviewed_at' => $now->copy()->subDays(11),
                ],
                'approvals' => [
                    [
                        'step' => $step1,
                        'status' => LeaveRequestApproval::STATUS_APPROVED,
                        'acted_by' => $manajer?->id,
                        'acted_at' => $now->copy()->subDays(12),
                    ],
                    [
                        'step' => $step2,
                        'status' => LeaveRequestApproval::STATUS_APPROVED,
                        'acted_by' => $direktur?->id,
                        'acted_at' => $now->copy()->subDays(11),
                    ],
                ],
            ],
        ];

        foreach ($scenarios as $scenario) {
            $leave = LeaveRequest::updateOrCreate($scenario['match'], $scenario['values']);

            foreach ($scenario['approvals'] as $entry) {
                $step = $entry['step'];
                LeaveRequestApproval::updateOrCreate(
                    [
                        'leave_request_id' => $leave->id,
                        'step_order' => $step->step_order,
                    ],
                    [
                        'workflow_step_id' => $step->id,
                        'step_name' => $step->name,
                        'role_id' => $step->role_id,
                        'status' => $entry['status'],
                        'acted_by' => $entry['acted_by'],
                        'acted_at' => $entry['acted_at'],
                        'note' => null,
                    ]
                );
            }
        }
    }
}
