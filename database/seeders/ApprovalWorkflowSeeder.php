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
        $direkturRole = Role::where('name', UserRole::Direktur->value)->first();

        if (!$manajerRole || !$direkturRole) {
            return;
        }

        // 1. Workflow Ketua KSM / Default (2 Tingkat: Manajer -> Direktur)
        $chairWorkflow = ApprovalWorkflow::where('name', 'Persetujuan Cuti Dokter Standar')->first();
        if ($chairWorkflow) {
            $chairWorkflow->update([
                'name' => 'Persetujuan Cuti Ketua KSM',
                'description' => 'Alur persetujuan cuti Ketua KSM 2 tingkat: langsung ke Manajer dilanjutkan persetujuan final Direktur.',
                'is_active' => true,
                'is_default' => true,
                'min_duration_days' => null,
                'max_duration_days' => null,
            ]);
        } else {
            $chairWorkflow = ApprovalWorkflow::updateOrCreate(
                ['name' => 'Persetujuan Cuti Ketua KSM'],
                [
                    'description' => 'Alur persetujuan cuti Ketua KSM 2 tingkat: langsung ke Manajer dilanjutkan persetujuan final Direktur.',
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

        ApprovalWorkflowStep::updateOrCreate(
            ['workflow_id' => $chairWorkflow->id, 'step_order' => 2],
            [
                'name' => 'Direktur',
                'role_id' => $direkturRole->id,
                'is_required' => true,
            ]
        );

        $chairWorkflow->steps()->where('step_order', '>', 2)->delete();

        // 2. Workflow Anggota KSM (3 Tingkat: Ketua KSM -> Manajer -> Direktur)
        if ($ketuaKsmRole) {
            $memberWorkflow = ApprovalWorkflow::updateOrCreate(
                ['name' => 'Persetujuan Cuti Anggota KSM'],
                [
                    'description' => 'Alur persetujuan cuti anggota KSM 3 tingkat: Ketua KSM dilanjutkan Manajer dan persetujuan final Direktur.',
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

            ApprovalWorkflowStep::updateOrCreate(
                ['workflow_id' => $memberWorkflow->id, 'step_order' => 3],
                [
                    'name' => 'Direktur',
                    'role_id' => $direkturRole->id,
                    'is_required' => true,
                ]
            );

            $memberWorkflow->steps()->where('step_order', '>', 3)->delete();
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
