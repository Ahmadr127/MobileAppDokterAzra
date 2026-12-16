<?php

namespace Tests\Feature;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use App\Models\ApprovalWorkflow;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApproval;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\ApprovalWorkflowSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $manajerUser;
    protected User $direkturUser;
    protected User $doctorUser;
    protected Doctor $doctor;
    protected Doctor $replacementDoctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ApprovalWorkflowSeeder::class);

        $this->adminUser = User::create([
            'name' => 'Admin Workflow',
            'email' => 'admin_wf@rsazra.co.id',
            'username' => 'admin_wf',
            'password' => bcrypt('password123'),
        ]);
        $this->adminUser->assignRole(UserRole::Admin);

        $this->manajerUser = User::create([
            'name' => 'Manajer Workflow',
            'email' => 'manajer_wf@rsazra.co.id',
            'username' => 'manajer_wf',
            'password' => bcrypt('password123'),
        ]);
        $this->manajerUser->assignRole(UserRole::Manajer);

        $this->direkturUser = User::create([
            'name' => 'Direktur Workflow',
            'email' => 'direktur_wf@rsazra.co.id',
            'username' => 'direktur_wf',
            'password' => bcrypt('password123'),
        ]);
        $this->direkturUser->assignRole(UserRole::Direktur);

        $this->doctorUser = User::create([
            'name' => 'dr. Uji Workflow',
            'email' => 'doc_wf@rsazra.co.id',
            'username' => 'doc_wf',
            'password' => bcrypt('password123'),
        ]);
        $this->doctorUser->assignRole(UserRole::Doctor);

        $this->doctor = Doctor::create([
            'user_id' => $this->doctorUser->id,
            'doctor_code' => 'DR-WF-01',
            'full_name' => 'dr. Uji Workflow, Sp.PD',
            'specialty' => 'Penyakit Dalam',
            'annual_leave_quota' => 10,
            'is_active' => true,
        ]);

        $repUser = User::create([
            'name' => 'dr. Pengganti WF',
            'email' => 'rep_wf@rsazra.co.id',
            'username' => 'rep_wf',
            'password' => bcrypt('password123'),
        ]);
        $repUser->assignRole(UserRole::Doctor);

        $this->replacementDoctor = Doctor::create([
            'user_id' => $repUser->id,
            'doctor_code' => 'DR-WF-02',
            'full_name' => 'dr. Pengganti WF, Sp.PD',
            'specialty' => 'Penyakit Dalam',
            'annual_leave_quota' => 12,
            'is_active' => true,
        ]);
    }

    public function test_non_admin_cannot_access_workflow_management(): void
    {
        foreach ([$this->manajerUser, $this->direkturUser, $this->doctorUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get('/dashboard/workflows')->assertStatus(403);
            $this->actingAs($nonAdmin)->get('/dashboard/workflows/create')->assertStatus(403);
            $this->actingAs($nonAdmin)->post('/dashboard/workflows', [])->assertStatus(403);
        }
    }

    public function test_admin_crud_workflow_and_default_protection(): void
    {
        $manajerRole = Role::where('name', UserRole::Manajer->value)->firstOrFail();
        $komiteRole = Role::create([
            'name' => 'komite_medis',
            'display_name' => 'Komite Medis',
            'description' => 'Komite Medis RS Azra',
        ]);
        $komiteRole->permissions()->sync(
            Permission::whereIn('name', ['dashboard:view', 'leave:view', 'leave:approve'])->pluck('id')->all()
        );
        $komiteUser = User::create([
            'name' => 'dr. Komite Medis',
            'email' => 'komite_wf@rsazra.co.id',
            'username' => 'komite_wf',
            'password' => bcrypt('password123'),
        ]);
        $komiteUser->assignRole($komiteRole->name);
        $direkturRole = $komiteRole;

        $this->actingAs($this->adminUser)->get('/dashboard/workflows')
            ->assertStatus(200)
            ->assertSee('Persetujuan Cuti Ketua KSM')
            ->assertSee('Persetujuan Cuti Anggota KSM');

        $this->actingAs($this->adminUser)->get('/dashboard/workflows/create')
            ->assertStatus(200)
            ->assertSee('Tambah Workflow Approval');

        // Buat workflow baru
        $this->actingAs($this->adminUser)->post('/dashboard/workflows', [
            'name' => 'Workflow Cuti Panjang > 5 Hari',
            'description' => 'Untuk cuti durasi panjang',
            'min_duration_days' => 6,
            'max_duration_days' => null,
            'is_active' => 1,
            'steps' => [
                ['name' => 'Review Manajer', 'role_id' => $manajerRole->id],
                ['name' => 'Keputusan Direktur', 'role_id' => $direkturRole->id],
            ],
        ])->assertRedirect();

        $workflow = ApprovalWorkflow::where('name', 'Workflow Cuti Panjang > 5 Hari')->firstOrFail();
        $this->assertCount(2, $workflow->steps);

        // Detail & Edit page
        $this->actingAs($this->adminUser)->get("/dashboard/workflows/{$workflow->id}")
            ->assertStatus(200)
            ->assertSee('Review Manajer')
            ->assertSee('Keputusan Direktur');

        $this->actingAs($this->adminUser)->get("/dashboard/workflows/{$workflow->id}/edit")
            ->assertStatus(200)
            ->assertSee('Ubah Workflow Approval');

        // Update workflow
        $this->actingAs($this->adminUser)->patch("/dashboard/workflows/{$workflow->id}", [
            'name' => 'Workflow Cuti Panjang Updated',
            'description' => 'Updated deskripsi',
            'min_duration_days' => 5,
            'max_duration_days' => 14,
            'is_active' => 1,
            'steps' => [
                ['name' => 'Verifikasi Manajer', 'role_id' => $manajerRole->id],
            ],
        ])->assertRedirect(route('dashboard.workflows.show', $workflow->id));

        $workflow->refresh();
        $this->assertEquals('Workflow Cuti Panjang Updated', $workflow->name);
        $this->assertCount(1, $workflow->steps);

        // Jadikan default -> workflow default tidak boleh dihapus
        $this->actingAs($this->adminUser)->patch("/dashboard/workflows/{$workflow->id}/default")->assertRedirect();
        $this->assertTrue($workflow->fresh()->is_default);

        $this->actingAs($this->adminUser)->delete("/dashboard/workflows/{$workflow->id}")
            ->assertSessionHasErrors('workflow');

        // Kembalikan default ke workflow standar (Ketua KSM) lalu hapus workflow uji
        $stdWorkflow = ApprovalWorkflow::where('name', 'Persetujuan Cuti Ketua KSM')->firstOrFail();
        $this->actingAs($this->adminUser)->patch("/dashboard/workflows/{$stdWorkflow->id}/default")->assertRedirect();

        $this->actingAs($this->adminUser)->delete("/dashboard/workflows/{$workflow->id}")->assertRedirect();
        $this->assertSoftDeleted('approval_workflows', ['id' => $workflow->id]);
    }

    public function test_three_step_custom_workflow_approval_rejection_and_snapshot_immutability(): void
    {
        // Buat custom role "Kepala SMF" dengan permission dashboard:view, leave:view, leave:approve
        $smfRole = Role::create([
            'name' => 'kepala_smf',
            'display_name' => 'Kepala SMF',
            'description' => 'Kepala Staf Medis Fungsional',
            'is_system' => false,
        ]);
        $permIds = Permission::whereIn('name', [
            PermissionName::DashboardView->value,
            PermissionName::LeaveView->value,
            PermissionName::LeaveApprove->value,
        ])->pluck('id');
        $smfRole->permissions()->sync($permIds);

        $smfUser = User::create([
            'name' => 'dr. Kepala SMF',
            'email' => 'smf_wf@rsazra.co.id',
            'username' => 'smf_wf',
            'password' => bcrypt('password123'),
        ]);
        $smfUser->assignRole($smfRole->name);

        $manajerRole = Role::where('name', UserRole::Manajer->value)->firstOrFail();
        $komiteRole = Role::create([
            'name' => 'komite_medis',
            'display_name' => 'Komite Medis',
            'description' => 'Komite Medis RS Azra',
        ]);
        $komiteRole->permissions()->sync(
            Permission::whereIn('name', ['dashboard:view', 'leave:view', 'leave:approve'])->pluck('id')->all()
        );
        $komiteUser = User::create([
            'name' => 'dr. Komite Medis',
            'email' => 'komite_wf@rsazra.co.id',
            'username' => 'komite_wf',
            'password' => bcrypt('password123'),
        ]);
        $komiteUser->assignRole($komiteRole->name);
        $direkturRole = $komiteRole;

        // Buat workflow 3 tahap & jadikan default
        $this->actingAs($this->adminUser)->post('/dashboard/workflows', [
            'name' => 'Workflow 3 Tahap SMF',
            'description' => 'Kepala SMF -> Manajer -> Direktur',
            'is_active' => 1,
            'is_default' => 1,
            'steps' => [
                ['name' => 'Persetujuan Kepala SMF', 'role_id' => $smfRole->id],
                ['name' => 'Verifikasi Manajer', 'role_id' => $manajerRole->id],
                ['name' => 'Persetujuan Direktur', 'role_id' => $direkturRole->id],
            ],
        ])->assertRedirect();

        $wf3 = ApprovalWorkflow::where('name', 'Workflow 3 Tahap SMF')->firstOrFail();
        $this->assertTrue($wf3->is_default);

        // Dokter mengajukan cuti 2 hari -> memakai Workflow 3 Tahap SMF
        $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => Carbon::now()->addDays(3)->toDateString(),
            'end_date' => Carbon::now()->addDays(4)->toDateString(),
            'leave_reason_category' => 'seminar',
            'poli_replacement_doctor_id' => $this->replacementDoctor->id,
            'igd_visite_replacement_doctor_id' => $this->replacementDoctor->id,
            'attachment' => UploadedFile::fake()->create('bukti_3step.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('leaves.index'));

        $leave = LeaveRequest::where('doctor_id', $this->doctor->id)->latest('id')->firstOrFail();
        $this->assertEquals($wf3->id, $leave->workflow_id);
        $this->assertEquals(1, $leave->current_step_order);
        $this->assertCount(3, $leave->approvals);

        // Snapshot immutability: ubah template workflow menjadi 1 tahap -> leave yang sudah diajukan tetap 3 tahap!
        $this->actingAs($this->adminUser)->patch("/dashboard/workflows/{$wf3->id}", [
            'name' => 'Workflow 3 Tahap SMF',
            'is_active' => 1,
            'steps' => [
                ['name' => 'Hanya Direktur', 'role_id' => $direkturRole->id],
            ],
        ])->assertRedirect();

        $this->assertCount(3, $leave->fresh()->approvals);

        // Manajer & Direktur ditolak 403 di step 1 (harus Kepala SMF)
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertStatus(403);
        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertStatus(403);

        // Step 1: Kepala SMF approve -> kuota belum berkurang
        $this->actingAs($smfUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();
        $this->assertEquals(10, $this->doctor->fresh()->annual_leave_quota);
        $this->assertEquals(2, $leave->fresh()->current_step_order);

        // Step 2: Manajer approve -> kuota belum berkurang
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();
        $this->assertEquals(10, $this->doctor->fresh()->annual_leave_quota);
        $this->assertEquals(3, $leave->fresh()->current_step_order);

        // Step 3: Komite Medis approve final -> jumlah cuti terpakai bertambah
        $usedBefore = $this->doctor->usedLeaveDays();
        $this->actingAs($komiteUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();
        $this->assertEquals($usedBefore + $leave->duration_days, $this->doctor->fresh()->usedLeaveDays());
        $this->assertEquals('disetujui', $leave->fresh()->status);

        // Surat cuti PDF langsung di-stream (tanpa page review HTML)
        $this->actingAs($this->doctorUser)->get("/cuti/{$leave->id}/surat")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');

        // Lampiran disimpan di private storage (disk local), TIDAK di public/bukti-cuti/
        $att = $leave->attachments()->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($att->storage_key));
        $this->assertFileDoesNotExist(public_path('bukti-cuti/' . basename($att->storage_key)));

        // Download lampiran via controller berjalan dengan baik
        $this->actingAs($this->adminUser)->get("/dashboard/cuti/{$leave->id}/lampiran")
            ->assertStatus(200);

        Storage::disk('local')->delete($att->storage_key);

        // Uji penolakan di step 1 pada workflow 3 tahap -> step 2 & 3 menjadi skipped
        $this->actingAs($this->adminUser)->patch("/dashboard/workflows/{$wf3->id}", [
            'name' => 'Workflow 3 Tahap SMF',
            'is_active' => 1,
            'steps' => [
                ['name' => 'Persetujuan Kepala SMF', 'role_id' => $smfRole->id],
                ['name' => 'Verifikasi Manajer', 'role_id' => $manajerRole->id],
                ['name' => 'Persetujuan Direktur', 'role_id' => $direkturRole->id],
            ],
        ])->assertRedirect();

        $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => Carbon::now()->addDays(6)->toDateString(),
            'end_date' => Carbon::now()->addDays(7)->toDateString(),
            'leave_reason_category' => 'liburan',
            'poli_replacement_doctor_id' => $this->replacementDoctor->id,
            'igd_visite_replacement_doctor_id' => $this->replacementDoctor->id,
            'attachment' => UploadedFile::fake()->create('bukti_reject.pdf', 80, 'application/pdf'),
        ])->assertRedirect(route('leaves.index'));

        $leaveReject = LeaveRequest::where('doctor_id', $this->doctor->id)->latest('id')->firstOrFail();

        $usedBeforeReject = $this->doctor->fresh()->usedLeaveDays();
        $this->actingAs($smfUser)->post("/dashboard/cuti/{$leaveReject->id}/reject", [
            'reviewer_note' => 'Jadwal jaga SMF padat.',
        ])->assertRedirect();

        $this->assertEquals($usedBeforeReject, $this->doctor->fresh()->usedLeaveDays());
        $this->assertDatabaseHas('leave_request_approvals', [
            'leave_request_id' => $leaveReject->id,
            'step_order' => 1,
            'status' => LeaveRequestApproval::STATUS_REJECTED,
        ]);
        $this->assertDatabaseHas('leave_request_approvals', [
            'leave_request_id' => $leaveReject->id,
            'step_order' => 2,
            'status' => LeaveRequestApproval::STATUS_SKIPPED,
        ]);
        $this->assertDatabaseHas('leave_request_approvals', [
            'leave_request_id' => $leaveReject->id,
            'step_order' => 3,
            'status' => LeaveRequestApproval::STATUS_SKIPPED,
        ]);

        $attReject = $leaveReject->attachments()->first();
        if ($attReject) {
            Storage::disk('local')->delete($attReject->storage_key);
        }
    }
}
