<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\Doctor;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MobileApiSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_api_login_ksm_leave_and_dashboard_sync(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $manajerRole = Role::where('name', UserRole::Manajer->value)->firstOrFail();
        $direkturRole = Role::where('name', UserRole::Direktur->value)->firstOrFail();

        $wf = ApprovalWorkflow::create([
            'name' => 'Mobile Sync Workflow',
            'is_active' => true,
            'is_default' => true,
        ]);
        ApprovalWorkflowStep::create([
            'workflow_id' => $wf->id,
            'step_order' => 1,
            'name' => 'Manajer',
            'role_id' => $manajerRole->id,
            'is_required' => true,
        ]);
        ApprovalWorkflowStep::create([
            'workflow_id' => $wf->id,
            'step_order' => 2,
            'name' => 'Direktur',
            'role_id' => $direkturRole->id,
            'is_required' => true,
        ]);

        $chairUser = User::create([
            'name' => 'dr. Kevin Irawan, Sp.PD',
            'username' => 'dr.kevin',
            'email' => 'kevin@rsazra.test',
            'password' => Hash::make('rsazra'),
        ]);
        $chairUser->syncRoles([UserRole::KetuaKsm]);
        Doctor::create([
            'user_id' => $chairUser->id,
            'doctor_code' => 'KSM-PD-01',
            'full_name' => 'dr. Kevin Irawan, Sp.PD',
            'specialty' => 'KSM Penyakit Dalam',
            'ksm_name' => 'KSM Penyakit Dalam',
            'is_ksm_chair' => true,
            'is_active' => true,
        ]);

        $memberUser = User::create([
            'name' => 'dr. Suryanto, Sp.PD',
            'username' => 'dr.suryanto',
            'email' => 'suryanto@rsazra.test',
            'password' => Hash::make('rsazra'),
        ]);
        $memberUser->syncRoles([UserRole::Doctor]);
        Doctor::create([
            'user_id' => $memberUser->id,
            'doctor_code' => 'KSM-PD-02',
            'full_name' => 'dr. Suryanto, Sp.PD',
            'specialty' => 'KSM Penyakit Dalam',
            'ksm_name' => 'KSM Penyakit Dalam',
            'is_ksm_chair' => false,
            'is_active' => true,
        ]);

        $adminUser = User::create([
            'name' => 'Admin',
            'username' => 'admin.azra',
            'email' => 'admin@rsazra.test',
            'password' => Hash::make('rsazra'),
        ]);
        $adminUser->syncRoles([UserRole::Admin]);

        // Login member via API
        $loginRes = $this->postJson('/api/v1/auth/login', [
            'username' => 'dr.suryanto',
            'password' => 'rsazra',
        ]);
        $loginRes->assertOk()
            ->assertJsonPath('user.portal_type', 'doctor')
            ->assertJsonPath('user.doctor.ksm_name', 'KSM Penyakit Dalam')
            ->assertJsonPath('user.doctor.is_ksm_chair', false);

        $memberToken = $loginRes->json('token');

        // Submit leave via API
        $leaveRes = $this->withToken($memberToken)->postJson('/api/v1/doctor/leaves', [
            'start_date' => date('Y-m-d', strtotime('+1 day')),
            'end_date' => date('Y-m-d', strtotime('+2 days')),
            'leave_reason_category' => 'seminar',
        ]);
        $leaveRes->assertStatus(201)
            ->assertJsonPath('data.approvals.0.role_name', 'Ketua KSM');

        $leaveId = $leaveRes->json('data.id');

        // Chair logs in & sees pending leave on doctor/home + approves
        $this->withoutToken();
        $this->app['auth']->forgetGuards();
        $chairToken = $this->postJson('/api/v1/auth/login', [
            'username' => 'dr.kevin',
            'password' => 'rsazra',
        ])->assertOk()->json('token');

        $this->withToken($chairToken)->getJson('/api/v1/doctor/home')
            ->assertOk()
            ->assertJsonPath('can_approve_ksm', true)
            ->assertJsonCount(1, 'ksm_pending_leaves');

        $this->withToken($chairToken)->postJson("/api/v1/doctor/leaves/{$leaveId}/ksm-approve")
            ->assertOk();

        // Admin logs in & sees dashboard summary
        $this->withoutToken();
        $this->app['auth']->forgetGuards();
        $adminToken = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin.azra',
            'password' => 'rsazra',
        ])->assertOk()
            ->assertJsonPath('user.portal_type', 'dashboard')
            ->json('token');

        $this->withToken($adminToken)->getJson('/api/v1/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('leaves.pending', 1);
    }
}
