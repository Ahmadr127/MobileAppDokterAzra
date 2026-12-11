<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Models\LeaveRequestApproval;
use App\Models\User;
use App\Services\LeaveWorkflowService;
use Carbon\Carbon;
use Database\Seeders\ApprovalWorkflowSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RbacLeaveAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctorUser;
    protected Doctor $doctor;
    protected Doctor $replacementDoctor;
    protected User $adminUser;
    protected User $manajerUser;
    protected User $direkturUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ApprovalWorkflowSeeder::class);

        $this->doctorUser = User::create([
            'name' => 'dr. Uji Cuti',
            'email' => 'uji_cuti@rsazra.co.id',
            'username' => 'uji_cuti',
            'password' => bcrypt('password123'),
        ]);
        $this->doctorUser->assignRole(UserRole::Doctor);

        $this->doctor = Doctor::create([
            'user_id' => $this->doctorUser->id,
            'doctor_code' => 'DR-RBAC-01',
            'full_name' => 'dr. Uji Cuti, Sp.PD',
            'specialty' => 'Penyakit Dalam',
            'annual_leave_quota' => 5,
            'is_active' => true,
        ]);

        $repUser = User::create([
            'name' => 'dr. Pengganti RBAC',
            'email' => 'rep_rbac@rsazra.co.id',
            'username' => 'rep_rbac',
            'password' => bcrypt('password123'),
        ]);
        $repUser->assignRole(UserRole::Doctor);

        $this->replacementDoctor = Doctor::create([
            'user_id' => $repUser->id,
            'doctor_code' => 'DR-RBAC-02',
            'full_name' => 'dr. Pengganti RBAC, Sp.PD',
            'specialty' => 'Penyakit Dalam',
            'annual_leave_quota' => 12,
            'is_active' => true,
        ]);

        $this->adminUser = User::create([
            'name' => 'Admin RBAC',
            'email' => 'admin_rbac@rsazra.co.id',
            'username' => 'admin_rbac',
            'password' => bcrypt('password123'),
        ]);
        $this->adminUser->assignRole(UserRole::Admin);

        $this->manajerUser = User::create([
            'name' => 'Manajer RBAC',
            'email' => 'manajer_rbac@rsazra.co.id',
            'username' => 'manajer_rbac',
            'password' => bcrypt('password123'),
        ]);
        $this->manajerUser->assignRole(UserRole::Manajer);

        $this->direkturUser = User::create([
            'name' => 'Direktur RBAC',
            'email' => 'direktur_rbac@rsazra.co.id',
            'username' => 'direktur_rbac',
            'password' => bcrypt('password123'),
        ]);
        $this->direkturUser->assignRole(UserRole::Direktur);
    }

    protected function submitPendingLeave(int $startOffsetDays = 4, int $endOffsetDays = 5, string $reason = 'seminar'): LeaveRequest
    {
        return app(LeaveWorkflowService::class)->submit($this->doctor, [
            'start_date' => Carbon::now()->addDays($startOffsetDays)->toDateString(),
            'end_date' => Carbon::now()->addDays($endOffsetDays)->toDateString(),
            'leave_reason_category' => $reason,
            'poli_replacement_doctor_id' => $this->replacementDoctor->id,
            'igd_visite_replacement_doctor_id' => $this->replacementDoctor->id,
        ]);
    }

    public function test_full_two_level_approval_deducts_quota_and_locks_final_leave(): void
    {
        $leave = $this->submitPendingLeave(4, 5, 'seminar');

        // Manajer & Direktur tidak boleh menghapus pengajuan cuti
        $this->actingAs($this->manajerUser)->delete("/dashboard/cuti/{$leave->id}")->assertStatus(403);
        $this->actingAs($this->direkturUser)->delete("/dashboard/cuti/{$leave->id}")->assertStatus(403);

        // Direktur tidak boleh melompati tahap 1 (Manajer)
        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertStatus(403);

        // Step 1: Manajer approve
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();
        $this->assertEquals(5, $this->doctor->fresh()->annual_leave_quota);
        $this->assertNull($leave->fresh()->reviewer_note);
        $this->assertEquals(2, $leave->fresh()->current_step_order);

        // Setelah Manajer setuju, pengajuan cuti tetap tampil dengan badge Manajer: Disetujui tanpa status Direktur: Proses / Menunggu Direktur
        $this->actingAs($this->manajerUser)->get('/dashboard/cuti')
            ->assertStatus(200)
            ->assertSee($this->doctor->full_name)
            ->assertSee('Manajer: Disetujui')
            ->assertDontSee('Direktur: Proses')
            ->assertDontSee('Menunggu Direktur');

        // Manajer tidak bisa approve dua kali
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertStatus(403);

        // Step 2: Direktur approve final -> jumlah cuti terpakai bertambah
        $usedBefore = $this->doctor->usedLeaveDays();
        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();
        $this->assertEquals($usedBefore + $leave->duration_days, $this->doctor->fresh()->usedLeaveDays());
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'disetujui',
            'current_step_order' => null,
            'reviewer_note' => null,
        ]);

        // Tampilan tabel Direktur menampilkan 2 badge (Manajer & Direktur) tanpa teks panjang approval
        $this->actingAs($this->direkturUser)->get('/dashboard/cuti')
            ->assertStatus(200)
            ->assertSee('Manajer: Disetujui')
            ->assertSee('Direktur: Disetujui')
            ->assertDontSee('Disetujui lengkap oleh Direktur RS Azra');

        // Halaman detail cuti dapat diakses oleh Admin, Manajer, dan Direktur
        foreach ([$this->adminUser, $this->manajerUser, $this->direkturUser] as $staff) {
            $this->actingAs($staff)->get("/dashboard/cuti/{$leave->id}")
                ->assertStatus(200)
                ->assertSee('Detail Pengajuan Cuti Dokter')
                ->assertSee($this->doctor->full_name);
        }

        // Edit cuti sudah dihapus (405), delete oleh role tanpa leave:delete ditolak (403), sedangkan Admin dengan leave:delete bisa menghapus
        $this->actingAs($this->adminUser)->patch("/dashboard/cuti/{$leave->id}", [])->assertStatus(405);
        $this->actingAs($this->manajerUser)->delete("/dashboard/cuti/{$leave->id}")->assertStatus(403);
        $this->actingAs($this->direkturUser)->delete("/dashboard/cuti/{$leave->id}")->assertStatus(403);
        $this->actingAs($this->adminUser)->delete("/dashboard/cuti/{$leave->id}")->assertRedirect();
        $this->assertSoftDeleted('leave_requests', ['id' => $leave->id]);
    }

    public function test_rejection_at_l1_and_l2_does_not_deduct_quota(): void
    {
        $leaveL1 = $this->submitPendingLeave(6, 7, 'liburan');

        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leaveL1->id}/reject", [
            'reviewer_note' => 'Jadwal poli belum ada pengganti aktif.',
        ])->assertRedirect();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveL1->id,
            'status' => 'ditolak',
            'current_step_order' => null,
            'rejected_by' => $this->manajerUser->id,
        ]);
        $this->assertDatabaseHas('leave_request_approvals', [
            'leave_request_id' => $leaveL1->id,
            'step_order' => 1,
            'status' => LeaveRequestApproval::STATUS_REJECTED,
        ]);
        $this->assertDatabaseHas('leave_request_approvals', [
            'leave_request_id' => $leaveL1->id,
            'step_order' => 2,
            'status' => LeaveRequestApproval::STATUS_SKIPPED,
        ]);
        $this->assertEquals(5, $this->doctor->fresh()->annual_leave_quota);

        $leaveL2 = $this->submitPendingLeave(8, 9, 'liburan');
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leaveL2->id}/approve")->assertRedirect();

        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leaveL2->id}/reject", [
            'reviewer_note' => 'Kebutuhan pelayanan rawat inap tinggi pada periode tersebut.',
        ])->assertRedirect();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveL2->id,
            'status' => 'ditolak',
            'current_step_order' => null,
            'rejected_by' => $this->direkturUser->id,
        ]);
        $this->assertEquals(5, $this->doctor->fresh()->annual_leave_quota);
    }

    public function test_doctor_can_submit_without_quota_limit_and_cancel_only_before_manager_approval(): void
    {
        // Tidak ada batasan kuota cuti (9 hari tetap diterima walau annual_leave_quota = 5)
        $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => Carbon::now()->addDays(2)->toDateString(),
            'end_date' => Carbon::now()->addDays(10)->toDateString(),
            'leave_reason_category' => 'liburan',
            'poli_replacement_doctor_id' => $this->replacementDoctor->id,
            'igd_visite_replacement_doctor_id' => $this->replacementDoctor->id,
            'attachment' => UploadedFile::fake()->create('cuti.pdf', 100, 'application/pdf'),
        ])->assertRedirect('/cuti');

        $cancelableLeave = LeaveRequest::where('doctor_id', $this->doctor->id)->latest('id')->firstOrFail();

        // Sebelum diapprove Manajer, dokter dapat membatalkan cutinya (tersimpan dengan status dibatalkan)
        // Alasan pembatalan wajib diisi (5-500 karakter)
        $this->actingAs($this->doctorUser)
            ->delete("/cuti/{$cancelableLeave->id}/batal", ['cancel_reason' => 'abc'])
            ->assertSessionHasErrors('cancel_reason');
        $this->actingAs($this->doctorUser)
            ->delete("/cuti/{$cancelableLeave->id}/batal", ['cancel_reason' => str_repeat('a', 501)])
            ->assertSessionHasErrors('cancel_reason');

        $this->actingAs($this->doctorUser)
            ->delete("/cuti/{$cancelableLeave->id}/batal", ['cancel_reason' => 'Jadwal kegiatan diundur oleh panitia.'])
            ->assertRedirect('/cuti');
        $this->assertDatabaseHas('leave_requests', [
            'id' => $cancelableLeave->id,
            'status' => 'dibatalkan',
            'reviewer_note' => 'Jadwal kegiatan diundur oleh panitia.',
            'deleted_at' => null,
        ]);
        $this->actingAs($this->doctorUser)->get('/cuti')->assertSee('Dibatalkan');
        $this->actingAs($this->manajerUser)->get('/dashboard/cuti')->assertSee('Dibatalkan');

        // Ajukan ulang, lalu Manajer approve -> dokter TIDAK dapat membatalkan lagi
        $lockedLeave = $this->submitPendingLeave(12, 13, 'seminar');
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$lockedLeave->id}/approve")->assertRedirect();

        $this->actingAs($this->doctorUser)
            ->delete("/cuti/{$lockedLeave->id}/batal")
            ->assertStatus(403);
    }

    public function test_leave_report_page_respects_leave_report_permission(): void
    {
        $adminUser = User::create([
            'name' => 'Admin Laporan Test',
            'email' => 'admin_laporan@rsazra.co.id',
            'username' => 'admin_laporan_test',
            'password' => bcrypt('password123'),
        ]);
        $adminUser->assignRole(UserRole::Admin);

        $this->actingAs($adminUser)->get('/dashboard/laporan-cuti')->assertStatus(200);
        $this->actingAs($adminUser)->get('/dashboard/laporan-cuti/pdf')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->manajerUser)->get('/dashboard/laporan-cuti')->assertStatus(200);
        $this->actingAs($this->manajerUser)->get('/dashboard/laporan-cuti/pdf')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->direkturUser)->get('/dashboard/laporan-cuti')->assertStatus(403);
        $this->actingAs($this->direkturUser)->get('/dashboard/laporan-cuti/pdf')->assertStatus(403);
        $this->actingAs($this->doctorUser)->get('/dashboard/laporan-cuti')->assertStatus(403);
    }

    public function test_doctor_without_profile_gets_403_and_does_not_fallback(): void
    {
        $orphanDoctorUser = User::create([
            'name' => 'Dokter Tanpa Profil',
            'email' => 'orphan_doc@rsazra.co.id',
            'username' => 'orphan_doc',
            'password' => bcrypt('password123'),
        ]);
        $orphanDoctorUser->assignRole(UserRole::Doctor);

        $this->actingAs($orphanDoctorUser)->get('/beranda')->assertStatus(403);
        $this->actingAs($orphanDoctorUser)->get('/cuti')->assertStatus(403);
        $this->actingAs($orphanDoctorUser)->get('/jasmed')->assertStatus(403);
    }

    public function test_cross_role_notifications_and_leave_letter_print_authorization(): void
    {
        // Dokter mengajukan cuti -> Manajer menerima notifikasi
        $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => Carbon::now()->addDays(3)->toDateString(),
            'end_date' => Carbon::now()->addDays(4)->toDateString(),
            'leave_reason_category' => 'seminar',
            'poli_replacement_doctor_id' => $this->replacementDoctor->id,
            'igd_visite_replacement_doctor_id' => $this->replacementDoctor->id,
            'attachment' => UploadedFile::fake()->create('notif_cuti.pdf', 80, 'application/pdf'),
        ])->assertRedirect(route('leaves.index'));

        $leave = LeaveRequest::where('doctor_id', $this->doctor->id)->latest('id')->firstOrFail();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->manajerUser->id,
            'category' => 'cuti',
            'title' => 'Pengajuan Cuti Baru (Manajer)',
        ]);

        // Belum disetujui -> cetak surat ditolak 403
        $this->actingAs($this->doctorUser)->get("/cuti/{$leave->id}/surat")->assertStatus(403);
        $this->actingAs($this->manajerUser)->get('/dashboard/notifikasi')->assertStatus(200)->assertSee('Pengajuan Cuti Baru (Manajer)');

        // Manajer approve -> Direktur menerima notifikasi
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->direkturUser->id,
            'category' => 'cuti',
            'title' => 'Pengajuan Cuti Menunggu Persetujuan (Direktur)',
        ]);

        // Direktur approve -> surat cuti PDF langsung di-stream oleh dokter pemilik & staf dashboard, ditolak untuk dokter lain
        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();
        $this->actingAs($this->doctorUser)->get("/cuti/{$leave->id}/surat")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->adminUser)->get("/dashboard/cuti/{$leave->id}/surat")
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->replacementDoctor->user)->get("/cuti/{$leave->id}/surat")->assertStatus(403);

        $att = $leave->attachments()->first();
        if ($att) {
            Storage::disk('local')->delete($att->storage_key);
        }
    }
}
