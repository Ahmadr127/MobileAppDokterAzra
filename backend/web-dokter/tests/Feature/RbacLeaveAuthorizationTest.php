<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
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

    public function test_full_two_level_approval_deducts_quota_and_locks_final_leave(): void
    {
        $leave = LeaveRequest::create([
            'doctor_id' => $this->doctor->id,
            'leave_reason_category' => 'seminar',
            'start_date' => Carbon::now()->addDays(4)->toDateString(),
            'end_date' => Carbon::now()->addDays(5)->toDateString(),
            'duration_days' => 2,
            'poli_replacement_doctor_id' => $this->replacementDoctor->id,
            'igd_visite_replacement_doctor_id' => $this->replacementDoctor->id,
            'status' => 'pending',
            'approval_stage' => 'level_1_review',
            'submitted_at' => Carbon::now(),
        ]);

        // Manajer & Direktur tidak boleh menghapus pengajuan cuti
        $this->actingAs($this->manajerUser)->delete("/dashboard/cuti/{$leave->id}")->assertStatus(403);
        $this->actingAs($this->direkturUser)->delete("/dashboard/cuti/{$leave->id}")->assertStatus(403);

        // Step 1: Manajer approve L1
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/setujui-l1")->assertRedirect();
        $this->assertEquals(5, $this->doctor->fresh()->annual_leave_quota);
        $this->assertNull($leave->fresh()->reviewer_note);

        // Setelah Manajer setuju L1, pengajuan cuti TIDAK boleh hilang dari tabel Manajer (badge Manajer: Disetujui & Direktur: Menunggu)
        $this->actingAs($this->manajerUser)->get('/dashboard/cuti')
            ->assertStatus(200)
            ->assertSee($this->doctor->full_name)
            ->assertSee('Manajer: Disetujui')
            ->assertSee('Direktur: Menunggu');

        // Manajer tidak bisa approve L1 dua kali
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/setujui-l1")->assertStatus(403);

        // Step 2: Direktur approve L2 final -> kuota berkurang dari 5 ke 3, reviewer_note tetap null
        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leave->id}/setujui-l2")->assertRedirect();
        $this->assertEquals(3, $this->doctor->fresh()->annual_leave_quota);
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'disetujui',
            'approval_stage' => 'completed',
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

        // Edit cuti sudah dihapus (405) & delete cuti final ditolak (403)
        $this->actingAs($this->adminUser)->patch("/dashboard/cuti/{$leave->id}", [])->assertStatus(405);
        $this->actingAs($this->adminUser)->delete("/dashboard/cuti/{$leave->id}")->assertStatus(403);
    }

    public function test_rejection_at_l1_and_l2_does_not_deduct_quota(): void
    {
        $leaveL1 = LeaveRequest::create([
            'doctor_id' => $this->doctor->id,
            'leave_reason_category' => 'liburan',
            'start_date' => Carbon::now()->addDays(6)->toDateString(),
            'end_date' => Carbon::now()->addDays(7)->toDateString(),
            'duration_days' => 2,
            'poli_replacement_doctor_id' => $this->replacementDoctor->id,
            'igd_visite_replacement_doctor_id' => $this->replacementDoctor->id,
            'status' => 'pending',
            'approval_stage' => 'level_1_review',
            'submitted_at' => Carbon::now(),
        ]);

        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leaveL1->id}/tolak-l1", [
            'reviewer_note' => 'Jadwal poli belum ada pengganti aktif.',
        ])->assertRedirect();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveL1->id,
            'status' => 'ditolak',
            'approval_stage' => 'completed',
            'rejected_by' => $this->manajerUser->id,
        ]);
        $this->assertEquals(5, $this->doctor->fresh()->annual_leave_quota);

        $leaveL2 = LeaveRequest::create([
            'doctor_id' => $this->doctor->id,
            'leave_reason_category' => 'liburan',
            'start_date' => Carbon::now()->addDays(8)->toDateString(),
            'end_date' => Carbon::now()->addDays(9)->toDateString(),
            'duration_days' => 2,
            'poli_replacement_doctor_id' => $this->replacementDoctor->id,
            'igd_visite_replacement_doctor_id' => $this->replacementDoctor->id,
            'status' => 'pending',
            'approval_stage' => 'level_2_review',
            'submitted_at' => Carbon::now(),
        ]);

        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leaveL2->id}/tolak-l2", [
            'reviewer_note' => 'Kebutuhan pelayanan rawat inap tinggi pada periode tersebut.',
        ])->assertRedirect();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveL2->id,
            'status' => 'ditolak',
            'approval_stage' => 'completed',
            'rejected_by' => $this->direkturUser->id,
        ]);
        $this->assertEquals(5, $this->doctor->fresh()->annual_leave_quota);
    }

    public function test_doctor_cannot_submit_leave_exceeding_quota(): void
    {
        $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => Carbon::now()->addDays(2)->toDateString(),
            'end_date' => Carbon::now()->addDays(10)->toDateString(), // 9 hari > kuota 5 hari
            'leave_reason_category' => 'liburan',
            'poli_replacement_doctor_id' => $this->replacementDoctor->id,
            'igd_visite_replacement_doctor_id' => $this->replacementDoctor->id,
            'attachment' => UploadedFile::fake()->create('cuti.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('end_date');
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
            'title' => 'Pengajuan Cuti Baru (Tingkat 1)',
        ]);

        // Belum disetujui -> cetak surat ditolak 403
        $this->actingAs($this->doctorUser)->get("/cuti/{$leave->id}/surat")->assertStatus(403);
        $this->actingAs($this->manajerUser)->get('/dashboard/notifikasi')->assertStatus(200)->assertSee('Pengajuan Cuti Baru (Tingkat 1)');

        // Manajer approve L1 -> Direktur menerima notifikasi
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/setujui-l1")->assertRedirect();
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->direkturUser->id,
            'category' => 'cuti',
            'title' => 'Pengajuan Cuti Menunggu Persetujuan Final (L2)',
        ]);

        // Direktur approve L2 -> surat cuti dapat dicetak oleh dokter pemilik & staf dashboard, ditolak untuk dokter lain
        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leave->id}/setujui-l2")->assertRedirect();
        $this->actingAs($this->doctorUser)->get("/cuti/{$leave->id}/surat")->assertStatus(200)->assertSee('Ringkasan Surat Persetujuan Cuti Dokter');
        $this->actingAs($this->adminUser)->get("/dashboard/cuti/{$leave->id}/surat")->assertStatus(200);
        $this->actingAs($this->replacementDoctor->user)->get("/cuti/{$leave->id}/surat")->assertStatus(403);

        $att = $leave->attachments()->first();
        if ($att) {
            @unlink(base_path('../../storage/bukti-cuti/' . $att->storage_key));
        }
    }
}
