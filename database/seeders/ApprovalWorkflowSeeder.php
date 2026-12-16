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
        $ketuaKsmRole = Role::where('name', UserRole::KetuaKsm->value)->first();
        $manajerRole = Role::where('name', UserRole::Manajer->value)->first();

        if (!$manajerRole) {
            return;
        }

        // 1. Workflow Ketua KSM / Default (1 Tingkat: langsung ke Manajer)
        $chairWorkflow = ApprovalWorkflow::where('name', 'Persetujuan Cuti Dokter Standar')->first();
        if ($chairWorkflow) {
            $chairWorkflow->update([
                'name' => 'Persetujuan Cuti Ketua KSM',
                'description' => 'Alur persetujuan cuti Ketua KSM 1 tingkat: langsung ke Manajer.',
                'is_active' => true,
                'is_default' => true,
                'min_duration_days' => null,
                'max_duration_days' => null,
            ]);
        } else {
            $chairWorkflow = ApprovalWorkflow::updateOrCreate(
                ['name' => 'Persetujuan Cuti Ketua KSM'],
                [
                    'description' => 'Alur persetujuan cuti Ketua KSM 1 tingkat: langsung ke Manajer.',
                    'is_active' => true,
                    'is_default' => true,
                    'min_duration_days' => null,
                    'max_duration_days' => null,
                ]
            );
        }

        ApprovalWorkflowStep::updateOrCreate(
            ['workflow_id' => $chairWorkflow->id, 'step_order' => 1],
            [
                'name' => 'Manajer',
                'role_id' => $manajerRole->id,
                'is_required' => true,
            ]
        );

        $chairWorkflow->steps()->where('step_order', '>', 1)->delete();

        // 2. Workflow Anggota KSM (2 Tingkat: Ketua KSM -> Manajer)
        if ($ketuaKsmRole) {
            $memberWorkflow = ApprovalWorkflow::updateOrCreate(
                ['name' => 'Persetujuan Cuti Anggota KSM'],
                [
                    'description' => 'Alur persetujuan cuti anggota KSM 2 tingkat: Ketua KSM dilanjutkan persetujuan final Manajer.',
                    'is_active' => true,
                    'is_default' => false,
                    'min_duration_days' => null,
                    'max_duration_days' => null,
                ]
            );

            ApprovalWorkflowStep::updateOrCreate(
                ['workflow_id' => $memberWorkflow->id, 'step_order' => 1],
                [
                    'name' => 'Ketua KSM',
                    'role_id' => $ketuaKsmRole->id,
                    'is_required' => true,
                ]
            );

            ApprovalWorkflowStep::updateOrCreate(
                ['workflow_id' => $memberWorkflow->id, 'step_order' => 2],
                [
                    'name' => 'Manajer',
                    'role_id' => $manajerRole->id,
                    'is_required' => true,
                ]
            );

            $memberWorkflow->steps()->where('step_order', '>', 2)->delete();
        }

        // 3. Template Opsional (nonaktif bawaan, siap diaktifkan Admin)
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
