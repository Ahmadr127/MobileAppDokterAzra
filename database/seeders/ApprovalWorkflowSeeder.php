<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\Role;
use Illuminate\Database\Seeder;

class ApprovalWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $manajerRole = Role::where('name', UserRole::Manajer->value)->first();
        $direkturRole = Role::where('name', UserRole::Direktur->value)->first();

        if (!$manajerRole || !$direkturRole) {
            return;
        }

        // 1. Workflow Default Aktif: 2 Tingkat (Manajer -> Direktur)
        $standard = ApprovalWorkflow::updateOrCreate(
            ['name' => 'Persetujuan Cuti Dokter Standar'],
            [
                'description' => 'Alur persetujuan cuti standar 2 tingkat: Manajer dilanjutkan persetujuan final Direktur.',
                'is_active' => true,
                'is_default' => true,
                'min_duration_days' => null,
                'max_duration_days' => null,
            ]
        );

        ApprovalWorkflowStep::updateOrCreate(
            ['workflow_id' => $standard->id, 'step_order' => 1],
            [
                'name' => 'Manajer',
                'role_id' => $manajerRole->id,
                'is_required' => true,
            ]
        );

        ApprovalWorkflowStep::updateOrCreate(
            ['workflow_id' => $standard->id, 'step_order' => 2],
            [
                'name' => 'Direktur',
                'role_id' => $direkturRole->id,
                'is_required' => true,
            ]
        );

        $standard->steps()->where('step_order', '>', 2)->delete();

        // 2. Template Opsional (nonaktif bawaan agar perilaku awal tetap 2 tingkat, siap diaktifkan Admin)
        $shortLeave = ApprovalWorkflow::updateOrCreate(
            ['name' => 'Cuti Singkat (<= 2 Hari)'],
            [
                'description' => 'Alur persetujuan 1 tingkat oleh Manajer untuk cuti singkat maksimal 2 hari kerja.',
                'is_active' => false,
                'is_default' => false,
                'min_duration_days' => 1,
                'max_duration_days' => 2,
            ]
        );

        ApprovalWorkflowStep::updateOrCreate(
            ['workflow_id' => $shortLeave->id, 'step_order' => 1],
            [
                'name' => 'Manajer',
                'role_id' => $manajerRole->id,
                'is_required' => true,
            ]
        );

        $shortLeave->steps()->where('step_order', '>', 1)->delete();
    }
}
