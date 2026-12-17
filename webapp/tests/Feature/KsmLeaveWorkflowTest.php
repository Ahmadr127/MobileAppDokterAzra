<?php

namespace Tests\Feature;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\Doctor;
use App\Models\LeaveRequest;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KsmLeaveWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $chairUser;
    private Doctor $chairDoctor;
    private User $memberUser;
    private Doctor $memberDoctor;
    private Doctor $sameKsmDoctor;
    private User $otherChairUser;
    private Doctor $otherKsmDoctor;
    private User $manajerUser;
    private User $direkturUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $manajerRole = Role::where('name', UserRole::Manajer->value)->firstOrFail();

        $wf = ApprovalWorkflow::create([
            'name' => 'Default Test Workflow',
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

        $this->manajerUser = User::create([
            'name' => 'Manajer Test',
            'username' => 'manajer.test',
            'email' => 'manajer@test.local',
            'password' => Hash::make('password123'),
        ]);
        $this->manajerUser->assignRole(UserRole::Manajer);

        $this->direkturUser = User::create([
            'name' => 'Direktur Test',
            'username' => 'direktur.test',
            'email' => 'direktur@test.local',
            'password' => Hash::make('password123'),
        ]);
        $this->direkturUser->assignRole(UserRole::Direktur);

        $this->chairUser = User::create([
            'name' => 'dr. Chrisma Adryana Albandjar, Sp.An-KIC',
            'username' => 'dr.chrisma',
            'email' => 'chrisma@test.local',
            'password' => Hash::make('password123'),
        ]);
        $this->chairUser->syncRoles([UserRole::KetuaKsm]);
        $this->chairDoctor = Doctor::create([
            'user_id' => $this->chairUser->id,
            'doctor_code' => 'KSM-AN-01',
            'full_name' => 'dr. Chrisma Adryana Albandjar, Sp.An-KIC',
            'specialty' => 'KSM Anestesiologi',
            'ksm_name' => 'KSM Anestesiologi',
            'is_ksm_chair' => true,
            'annual_leave_quota' => 12,
            'is_active' => true,
        ]);

        $this->memberUser = User::create([
            'name' => 'dr. Stessy Natassa, Sp.An.',
            'username' => 'dr.stessy',
            'email' => 'stessy@test.local',
            'password' => Hash::make('password123'),
        ]);
        $this->memberUser->assignRole(UserRole::Doctor);
        $this->memberDoctor = Doctor::create([
            'user_id' => $this->memberUser->id,
            'doctor_code' => 'KSM-AN-02',
            'full_name' => 'dr. Stessy Natassa, Sp.An.',
            'specialty' => 'KSM Anestesiologi',
            'ksm_name' => 'KSM Anestesiologi',
            'is_ksm_chair' => false,
            'annual_leave_quota' => 12,
            'is_active' => true,
        ]);

        $sameKsmUser = User::create([
            'name' => 'dr. Puja Laksana Maqbul, Sp.An., FIPM',
            'username' => 'dr.puja',
            'email' => 'puja@test.local',
            'password' => Hash::make('password123'),
        ]);
        $sameKsmUser->assignRole(UserRole::Doctor);
        $this->sameKsmDoctor = Doctor::create([
            'user_id' => $sameKsmUser->id,
            'doctor_code' => 'KSM-AN-03',
            'full_name' => 'dr. Puja Laksana Maqbul, Sp.An., FIPM',
            'specialty' => 'KSM Anestesiologi',
            'ksm_name' => 'KSM Anestesiologi',
            'is_ksm_chair' => false,
            'annual_leave_quota' => 12,
            'is_active' => true,
        ]);

        $this->otherChairUser = User::create([
            'name' => 'dr. Kevin Irawan, Sp.PD',
            'username' => 'dr.kevin',
            'email' => 'kevin@test.local',
            'password' => Hash::make('password123'),
        ]);
        $this->otherChairUser->syncRoles([UserRole::KetuaKsm]);
        $this->otherKsmDoctor = Doctor::create([
            'user_id' => $this->otherChairUser->id,
            'doctor_code' => 'KSM-PD-01',
            'full_name' => 'dr. Kevin Irawan, Sp.PD',
            'specialty' => 'KSM Penyakit Dalam',
            'ksm_name' => 'KSM Penyakit Dalam',
            'is_ksm_chair' => true,
            'annual_leave_quota' => 12,
            'is_active' => true,
        ]);
    }

    public function test_ksm_member_leave_requires_ketua_ksm_approval_first_and_same_ksm_replacements(): void
    {
        // Permission leave:approve_ksm hanya dimiliki oleh role Ketua KSM
        $this->assertTrue($this->chairUser->hasPermission(PermissionName::LeaveApproveKsm));
        $this->assertFalse($this->memberUser->hasPermission(PermissionName::LeaveApproveKsm));
        $this->assertFalse($this->manajerUser->hasPermission(PermissionName::LeaveApproveKsm));

        // Beranda Anggota KSM tidak menampilkan Ringkasan Hari Ini, Jadwal Hari Ini, maupun Approval Cuti KSM
        $memberHome = $this->actingAs($this->memberUser)->get('/beranda');
        $memberHome->assertOk()
            ->assertSee('KSM Anestesiologi')
            ->assertSee('Anggota KSM')
            ->assertDontSee('Ringkasan Hari Ini')
            ->assertDontSee('Jadwal Hari Ini')
            ->assertDontSee('Approval Cuti Anggota');

        // Pencarian dokter pengganti hanya mengembalikan dokter dalam KSM yang sama
        $searchRes = $this->actingAs($this->memberUser)->getJson('/cuti/dokter-pengganti');
        $searchRes->assertOk()
            ->assertJsonFragment(['full_name' => $this->sameKsmDoctor->full_name])
            ->assertJsonFragment(['full_name' => $this->chairDoctor->full_name])
            ->assertJsonMissing(['full_name' => $this->otherKsmDoctor->full_name]);

        // Pengajuan dengan pengganti dari KSM lain ditolak
        $this->actingAs($this->memberUser)->post('/cuti', [
            'start_date' => date('Y-m-d', strtotime('+1 day')),
            'end_date' => date('Y-m-d', strtotime('+2 days')),
            'leave_reason_category' => 'seminar',
            'poli_replacement_doctor_id' => $this->otherKsmDoctor->id,
        ])->assertSessionHasErrors('poli_replacement_doctor_id');

        // Pengajuan valid dari Anggota KSM -> tahap 1 menunggu Ketua KSM
        $this->actingAs($this->memberUser)->post('/cuti', [
            'start_date' => date('Y-m-d', strtotime('+1 day')),
            'end_date' => date('Y-m-d', strtotime('+2 days')),
            'leave_reason_category' => 'seminar',
            'poli_replacement_doctor_id' => $this->sameKsmDoctor->id,
        ])->assertRedirect(route('leaves.index'));

        $leave = LeaveRequest::where('doctor_id', $this->memberDoctor->id)->firstOrFail();
        $this->assertEquals(1, $leave->current_step_order);
        $this->assertCount(2, $leave->approvals);
        $this->assertEquals('Ketua KSM', $leave->approvals[0]->step_name);
        $this->assertEquals('Manajer', $leave->approvals[1]->step_name);

        // Dokter pengganti menerima notifikasi & melihat pemberitahuan di Beranda
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->sameKsmDoctor->user_id,
            'category' => 'cuti',
            'title' => 'Penunjukan Dokter Pengganti Cuti',
        ]);
        $this->actingAs($this->sameKsmDoctor->user)->get('/beranda')
            ->assertOk()
            ->assertSee('Pemberitahuan Dokter Pengganti Cuti')
            ->assertSee($this->memberDoctor->full_name)
            ->assertSee('Pengganti Poli');

        // Kartu riwayat cuti anggota menampilkan status Ketua KSM
        $this->actingAs($this->memberUser)->get('/cuti')
            ->assertOk()
            ->assertSee('Ketua KSM: Belum Disetujui');

        // Manajer & Ketua KSM lain tidak bisa approve sebelum Ketua KSM Anestesiologi approve
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertStatus(403);
        $this->actingAs($this->otherChairUser)->post("/cuti/{$leave->id}/ksm-approve")->assertStatus(403);

        // Ketua KSM Anestesiologi melihat pengajuan di Beranda & menyetujui tahap 1
        $this->actingAs($this->chairUser)->get('/beranda')
            ->assertOk()
            ->assertSee('KSM Anestesiologi')
            ->assertSee('Ketua KSM')
            ->assertDontSee('Ringkasan Hari Ini')
            ->assertSee('Approval Cuti Anggota KSM Anestesiologi')
            ->assertSee($this->memberDoctor->full_name);

        $this->actingAs($this->chairUser)->post("/cuti/{$leave->id}/ksm-approve")->assertRedirect(route('home'));
        $leave->refresh();
        $this->assertEquals(2, $leave->current_step_order);

        $this->actingAs($this->memberUser)->get('/cuti')
            ->assertOk()
            ->assertSee('Ketua KSM: Sudah Disetujui');

        // Lanjut Manajer -> Disetujui final (Direktur hanya memantau)
        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertStatus(403);
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();
        $this->assertEquals('disetujui', $leave->fresh()->status);
    }

    public function test_ketua_ksm_leave_skips_ketua_ksm_step_and_goes_to_manajer(): void
    {
        $this->actingAs($this->chairUser)->post('/cuti', [
            'start_date' => date('Y-m-d', strtotime('+3 days')),
            'end_date' => date('Y-m-d', strtotime('+4 days')),
            'leave_reason_category' => 'ibadah',
            'poli_replacement_doctor_id' => $this->sameKsmDoctor->id,
        ])->assertRedirect(route('leaves.index'));

        $leave = LeaveRequest::where('doctor_id', $this->chairDoctor->id)->firstOrFail();
        $this->assertCount(1, $leave->approvals);
        $this->assertEquals('Manajer', $leave->approvals[0]->step_name);

        // Kartu riwayat cuti Ketua KSM tidak menampilkan badge Ketua KSM
        $this->actingAs($this->chairUser)->get('/cuti')
            ->assertOk()
            ->assertDontSee('Ketua KSM: Belum Disetujui')
            ->assertSee('Manajer: Belum Disetujui');

        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertStatus(403);
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();
        $this->assertEquals('disetujui', $leave->fresh()->status);
    }

    public function test_approved_replacement_doctor_cannot_apply_leave_on_same_dates_and_ksm_filter_works(): void
    {
        $start = date('Y-m-d', strtotime('+5 days'));
        $end = date('Y-m-d', strtotime('+6 days'));

        $this->actingAs($this->chairUser)->post('/cuti', [
            'start_date' => $start,
            'end_date' => $end,
            'leave_reason_category' => 'seminar',
            'poli_replacement_doctor_id' => $this->sameKsmDoctor->id,
        ])->assertRedirect(route('leaves.index'));

        $leave = LeaveRequest::where('doctor_id', $this->chairDoctor->id)->latest('id')->firstOrFail();

        // Filter status Proses pada dashboard cuti
        $this->actingAs($this->manajerUser)
            ->get('/dashboard/cuti?status=pending&ksm=' . urlencode('KSM Anestesiologi'))
            ->assertOk()
            ->assertSee($this->chairDoctor->full_name);

        // Approve oleh Manajer -> status menjadi Disetujui
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();

        $this->actingAs($this->manajerUser)
            ->get('/dashboard/cuti?status=disetujui&ksm=' . urlencode('KSM Anestesiologi'))
            ->assertOk()
            ->assertSee($this->chairDoctor->full_name);

        $this->actingAs($this->manajerUser)
            ->get('/dashboard/laporan-cuti?ksm=' . urlencode('KSM Anestesiologi'))
            ->assertOk()
            ->assertSee($this->chairDoctor->full_name);

        // Dokter pengganti yang sudah diapprove tidak bisa mengajukan cuti di tanggal yang sama
        $sameKsmUser = $this->sameKsmDoctor->user;
        $this->actingAs($sameKsmUser)->post('/cuti', [
            'start_date' => $start,
            'end_date' => $end,
            'leave_reason_category' => 'liburan',
            'poli_replacement_doctor_id' => $this->chairDoctor->id,
        ])->assertSessionHasErrors('start_date');
    }
}
