<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\JasmedItem;
use App\Models\LeaveAttachment;
use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\User;
use App\Services\LeaveWorkflowService;
use Carbon\Carbon;
use Database\Seeders\ApprovalWorkflowSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DoctorWebFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctorUser;
    protected Doctor $doctor;
    protected User $adminUser;
    protected User $manajerUser;
    protected User $direkturUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ApprovalWorkflowSeeder::class);

        $this->doctorUser = User::create([
            'name' => 'dr. Andi Pratama, Sp.PD',
            'email' => 'dokter_test@rsazra.co.id',
            'username' => 'dokter_test',
            'password' => bcrypt('password123'),
        ]);
        $this->doctorUser->assignRole(UserRole::Doctor);

        $this->doctor = Doctor::create([
            'user_id' => $this->doctorUser->id,
            'doctor_code' => 'DR-TEST-01',
            'full_name' => 'dr. Andi Pratama, Sp.PD',
            'specialty' => 'Penyakit Dalam',
            'annual_leave_quota' => 12,
            'is_active' => true,
        ]);

        $this->adminUser = User::create([
            'name' => 'Admin Test',
            'email' => 'admin_test@rsazra.co.id',
            'username' => 'admin_test',
            'password' => bcrypt('password123'),
        ]);
        $this->adminUser->assignRole(UserRole::Admin);

        $this->manajerUser = User::create([
            'name' => 'Manajer Test',
            'email' => 'manajer_test@rsazra.co.id',
            'username' => 'manajer_test',
            'password' => bcrypt('password123'),
        ]);
        $this->manajerUser->assignRole(UserRole::Manajer);

        $this->direkturUser = User::create([
            'name' => 'Direktur Test',
            'email' => 'direktur_test@rsazra.co.id',
            'username' => 'direktur_test',
            'password' => bcrypt('password123'),
        ]);
        $this->direkturUser->assignRole(UserRole::Direktur);
    }

    public function test_splash_page_renders_and_redirects_to_login()
    {
        $splash = $this->get('/splash');
        $splash->assertStatus(200);
        $splash->assertSee('DokterAzra');
        $splash->assertSee('Portal Mobile Dokter RS Azra Bogor');
        $splash->assertSee(route('login'), false);

        $this->get('/onboarding')->assertStatus(404);
    }

    public function test_unified_login_page_renders_and_redirects_by_role()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk Portal DokterAzra');
        $response->assertSee('Username');
        $response->assertSee('Kata Sandi');
        $response->assertDontSee('Akun Contoh');

        // Login sebagai Dokter -> ke /beranda
        $this->post('/login', [
            'username' => $this->doctorUser->username,
            'password' => 'password123',
        ])->assertRedirect('/beranda');
        $this->post('/logout');

        // Login sebagai Admin -> ke /dashboard
        $this->post('/login', [
            'username' => $this->adminUser->username,
            'password' => 'password123',
        ])->assertRedirect('/dashboard');
        $this->post('/logout');

        // Login sebagai Manajer -> ke /dashboard
        $this->post('/login', [
            'username' => $this->manajerUser->username,
            'password' => 'password123',
        ])->assertRedirect('/dashboard');
        $this->post('/logout');

        // Login sebagai Direktur -> ke /dashboard
        $this->post('/login', [
            'username' => $this->direkturUser->username,
            'password' => 'password123',
        ])->assertRedirect('/dashboard');
    }

    public function test_rbac_four_roles_enforcement()
    {
        // Dokter tidak boleh akses /dashboard/*
        $this->actingAs($this->doctorUser)->get('/dashboard')->assertStatus(403);
        $this->actingAs($this->doctorUser)->get('/dashboard/cuti')->assertStatus(403);
        $this->actingAs($this->doctorUser)->get('/dashboard/jasmed')->assertStatus(403);
        $this->actingAs($this->doctorUser)->get('/dashboard/jadwal-pasien')->assertStatus(403);

        // Admin, Manajer & Direktur tidak boleh akses /beranda (portal dokter) & bisa buka /dashboard + /dashboard/cuti
        foreach ([$this->adminUser, $this->manajerUser, $this->direkturUser] as $staff) {
            $this->actingAs($staff)->get('/beranda')->assertStatus(403);
            $this->actingAs($staff)->get('/dashboard')
                ->assertStatus(200)
                ->assertSee('Dashboard Utama Operasional RS Azra');
            $this->actingAs($staff)->get('/dashboard/cuti')->assertStatus(200);
            $this->actingAs($staff)->get('/dashboard/pengumuman')->assertStatus(404);
        }

        // Admin bisa akses seluruh modul operasional
        $this->actingAs($this->adminUser)->get('/dashboard/jasmed')->assertStatus(200);
        $this->actingAs($this->adminUser)->get('/dashboard/pasien')->assertStatus(200);
        $this->actingAs($this->adminUser)->get('/dashboard/jadwal-pasien')->assertStatus(200);
        $this->actingAs($this->adminUser)->get('/dashboard/users')->assertStatus(200);

        // Manajer & Direktur hanya untuk approval cuti (diblokir dari modul operasional)
        foreach ([$this->manajerUser, $this->direkturUser] as $approver) {
            $this->actingAs($approver)->get('/dashboard/jasmed')->assertStatus(403);
            $this->actingAs($approver)->get('/dashboard/pasien')->assertStatus(403);
            $this->actingAs($approver)->get('/dashboard/jadwal-pasien')->assertStatus(403);
            $this->actingAs($approver)->get('/dashboard/users')->assertStatus(403);
        }

        // Beranda dokter tidak lagi menampilkan Informasi RS Azra dan memiliki fitur cepat ajukan cuti
        $this->actingAs($this->doctorUser)->get('/beranda')
            ->assertStatus(200)
            ->assertDontSee('INFORMASI RUMAH SAKIT AZRA')
            ->assertSee('Ajukan Cuti Sekarang')
            ->assertSee(route('leaves.create'));

        // Uji approval berjenjang L1 (Manajer) -> L2 (Direktur)
        $otherDoctor = Doctor::where('id', '!=', $this->doctor->id)->first();
        if (!$otherDoctor) {
            $u2 = User::create([
                'name' => 'dr. Pengganti Test 2',
                'email' => 'pengganti_test2@rsazra.co.id',
                'username' => 'pengganti_test2',
                'password' => bcrypt('password123'),
            ]);
            $u2->assignRole(UserRole::Doctor);
            $otherDoctor = Doctor::create([
                'user_id' => $u2->id,
                'doctor_code' => 'DR-TEST2',
                'full_name' => 'dr. Pengganti Test 2, Sp.B',
                'specialty' => 'Bedah',
                'annual_leave_quota' => 12,
                'is_active' => true,
            ]);
        }

        $leave = app(LeaveWorkflowService::class)->submit($this->doctor, [
            'leave_reason_category' => 'seminar',
            'start_date' => Carbon::now()->addDays(3)->toDateString(),
            'end_date' => Carbon::now()->addDays(4)->toDateString(),
            'poli_replacement_doctor_id' => $otherDoctor->id,
            'igd_visite_replacement_doctor_id' => $otherDoctor->id,
        ]);

        // Admin & Direktur tidak boleh approve step 1 (Manajer)
        $this->actingAs($this->adminUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertStatus(403);
        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertStatus(403);

        // Manajer approve step 1 -> lanjut ke step 2 (Direktur)
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'current_step_order' => 2,
        ]);

        // Admin & Manajer tidak boleh approve step 2 (Direktur)
        $this->actingAs($this->adminUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertStatus(403);
        $this->actingAs($this->manajerUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertStatus(403);

        // Setelah step 1 disetujui, Direktur approve step 2 -> selesai & disetujui
        $this->actingAs($this->direkturUser)->post("/dashboard/cuti/{$leave->id}/approve")->assertRedirect();
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'disetujui',
            'current_step_order' => null,
        ]);
    }

    public function test_doctor_account_page_renders_profile_and_updates_preferences()
    {
        $akun = $this->actingAs($this->doctorUser)->get('/akun');
        $akun->assertStatus(200);
        $akun->assertSee($this->doctor->full_name);
        $akun->assertSee('Skala Font Aplikasi');
        $akun->assertDontSee('Notifikasi & Pengingat Visite');
        $akun->assertDontSee('Sembunyikan Nominal Jasmed');
        $akun->assertSee('azraConfirmModal');
        $akun->assertSee('data-confirm', false);
        $akun->assertDontSee('Sisa Kuota Cuti');

        $update = $this->actingAs($this->doctorUser)->patch('/akun', [
            'font_scale' => 'large',
        ]);
        $update->assertRedirect();
        $update->assertSessionHas('font_scale', 'large');
        $update->assertCookie('font_scale', 'large');
    }

    public function test_notifications_filter_works_by_category()
    {
        Notification::create([
            'user_id' => $this->doctorUser->id,
            'category' => 'jasmed',
            'title' => 'Jasmed Terverifikasi',
            'body' => 'Rincian jasa medis telah terverifikasi.',
            'is_read' => false,
        ]);

        $all = $this->actingAs($this->doctorUser)->get('/notifikasi');
        $all->assertStatus(200);
        $all->assertSee('Pusat Notifikasi');

        $jasmedOnly = $this->actingAs($this->doctorUser)->get('/notifikasi?category=jasmed');
        $jasmedOnly->assertStatus(200);
        $jasmedOnly->assertSee('Jasa Medis');
    }

    public function test_leave_pages_match_revised_requirements_and_submit()
    {
        $cutiIndex = $this->actingAs($this->doctorUser)->get('/cuti');
        $cutiIndex->assertStatus(200);
        $cutiIndex->assertSee('Ajukan Cuti Baru');
        $cutiIndex->assertSee('Cuti Terpakai');
        $cutiIndex->assertDontSee('Sisa Kuota');

        $otherDoctor = Doctor::where('id', '!=', $this->doctor->id)->first();
        if (!$otherDoctor) {
            $u2 = User::create([
                'name' => 'dr. Pengganti Test 2',
                'email' => 'pengganti_test2@rsazra.co.id',
                'username' => 'pengganti_test2',
                'password' => bcrypt('password123'),
            ]);
            $u2->assignRole(UserRole::Doctor);
            $otherDoctor = Doctor::create([
                'user_id' => $u2->id,
                'doctor_code' => 'DR-TEST2',
                'full_name' => 'dr. Pengganti Test 2, Sp.B',
                'specialty' => 'Bedah',
                'annual_leave_quota' => 12,
                'is_active' => true,
            ]);
        }

        $otherDoctor2 = Doctor::where('id', '!=', $this->doctor->id)
            ->where('id', '!=', $otherDoctor->id)
            ->first();
        if (!$otherDoctor2) {
            $u3 = User::create([
                'name' => 'dr. Pengganti Test 3',
                'email' => 'pengganti_test3@rsazra.co.id',
                'username' => 'pengganti_test3',
                'password' => bcrypt('password123'),
            ]);
            $u3->assignRole(UserRole::Doctor);
            $otherDoctor2 = Doctor::create([
                'user_id' => $u3->id,
                'doctor_code' => 'DR-TEST3',
                'full_name' => 'dr. Pengganti Test 3, Sp.PD',
                'specialty' => 'Penyakit Dalam',
                'annual_leave_quota' => 12,
                'is_active' => true,
            ]);
        }

        $form = $this->actingAs($this->doctorUser)->get('/cuti/ajukan');
        $form->assertStatus(200);
        $form->assertSee('Formulir Pengajuan Cuti');
        $form->assertSee($this->doctor->full_name);
        $form->assertSee('Cuti Terpakai');
        $form->assertSee('Durasi Cuti');
        $form->assertSee('name="poli_replacement_doctor_id"', false);
        $form->assertSee('name="igd_replacement_doctor_id"', false);
        $form->assertSee('name="visite_replacement_doctor_id"', false);
        $form->assertDontSee('Berkas Bukti / Surat');
        $form->assertDontSee('Sisa:');
        $form->assertDontSee('Selamat Bertugas,');
        $form->assertDontSee('Beranda');
        $form->assertSee('min="' . date('Y-m-d') . '"', false);

        // Endpoint lazy-loading pencarian dokter pengganti
        $searchRes = $this->actingAs($this->doctorUser)
            ->getJson('/cuti/dokter-pengganti?q=' . urlencode($otherDoctor->full_name));
        $searchRes->assertOk()
            ->assertJsonFragment(['id' => $otherDoctor->id, 'full_name' => $otherDoctor->full_name]);

        // Tanggal cuti dapat diajukan mulai Hari H (hari ini) dan tanpa dokter pengganti maupun berkas lampiran
        $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+1 day')),
            'leave_reason_category' => 'seminar',
        ])->assertRedirect(route('leaves.index'));

        // Tanggal yang sudah diajukan tidak boleh dipilih ulang (overlap ditolak)
        $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => date('Y-m-d', strtotime('+1 day')),
            'end_date' => date('Y-m-d', strtotime('+2 days')),
            'leave_reason_category' => 'seminar',
        ])->assertSessionHasErrors('start_date');

        $fakePdf = UploadedFile::fake()->create('surat_seminar.pdf', 120, 'application/pdf');

        // Dokter pengganti boleh sama untuk Poli, IGD, dan Visite
        $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => date('Y-m-d', strtotime('+2 days')),
            'end_date' => date('Y-m-d', strtotime('+3 days')),
            'leave_reason_category' => 'seminar',
            'poli_replacement_doctor_id' => $otherDoctor->id,
            'igd_replacement_doctor_id' => $otherDoctor->id,
            'visite_replacement_doctor_id' => $otherDoctor2->id,
            'attachment' => UploadedFile::fake()->create('surat_double.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('leaves.index'));

        $response = $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => date('Y-m-d', strtotime('+5 days')),
            'end_date' => date('Y-m-d', strtotime('+7 days')),
            'leave_reason_category' => 'lainnya',
            'custom_leave_reason' => 'Simposium Kardiologi Nasional',
            'poli_replacement_doctor_id' => $otherDoctor->id,
            'igd_replacement_doctor_id' => $otherDoctor2->id,
            'visite_replacement_doctor_id' => $otherDoctor->id,
            'attachment' => $fakePdf,
        ]);

        $response->assertRedirect('/cuti');
        $this->assertDatabaseHas('leave_requests', [
            'doctor_id' => $this->doctor->id,
            'duration_days' => 3,
            'status' => 'pending',
            'current_step_order' => 1,
            'leave_reason_category' => 'lainnya',
            'poli_replacement_doctor_id' => $otherDoctor->id,
            'igd_replacement_doctor_id' => $otherDoctor2->id,
            'visite_replacement_doctor_id' => $otherDoctor->id,
        ]);
        $this->assertDatabaseHas('leave_attachments', [
            'file_name' => 'surat_seminar.pdf',
        ]);

        foreach (['surat_seminar.pdf', 'surat_double.pdf'] as $name) {
            $attachment = LeaveAttachment::where('file_name', $name)->latest('id')->first();
            if ($attachment) {
                Storage::disk('local')->delete($attachment->storage_key);
            }
        }
    }

    public function test_dashboard_master_data_crud_is_restricted_to_admin()
    {
        // Dokter, Manajer, & Direktur diblokir dari CRUD operasional
        foreach ([$this->doctorUser, $this->manajerUser, $this->direkturUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get('/dashboard/users')->assertStatus(403);
            $this->actingAs($nonAdmin)->post('/dashboard/pasien', [])->assertStatus(403);
            $this->actingAs($nonAdmin)->post('/dashboard/jasmed', [])->assertStatus(403);
        }

        // Admin bisa buka Manajemen User dan tambah User Dokter baru
        $this->actingAs($this->adminUser)->get('/dashboard/users')
            ->assertStatus(200)
            ->assertSee('Tambah User');

        $doctorRole = \App\Models\Role::where('name', \App\Enums\UserRole::Doctor->value)->firstOrFail();
        $this->actingAs($this->adminUser)->post('/dashboard/users', [
            'name' => 'dr. Rina Kusuma, Sp.A',
            'specialty' => 'Spesialis Anak',
            'doctor_code' => 'DR-999',
            'username' => 'dr_rina_test',
            'email' => 'rina_test@rsazra.co.id',
            'password' => 'password123',
            'roles' => [$doctorRole->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('doctors', ['doctor_code' => 'DR-999']);
        $createdUser = User::where('username', 'dr_rina_test')->firstOrFail();
        $this->assertTrue($createdUser->isDoctor());

        // Admin bisa tambah, ubah, dan hapus Pasien
        $this->actingAs($this->adminUser)->post('/dashboard/pasien', [
            'medical_record_no' => 'RM-TEST-999',
            'full_name' => 'Tn. Budi Santoso',
            'age_years' => 45,
            'care_type' => 'Rawat Inap',
            'location_label' => 'Ruang Shofa 201',
            'clinical_note' => 'Observasi',
        ])->assertRedirect();

        $patient = Patient::where('medical_record_no', 'RM-TEST-999')->firstOrFail();

        $this->actingAs($this->adminUser)->get('/dashboard/pasien')
            ->assertStatus(200)
            ->assertSee('Daftar Pasien Terdaftar')
            ->assertSee('Tn. Budi Santoso')
            ->assertSee('RM-TEST-999');

        $this->actingAs($this->adminUser)->get('/dashboard/jadwal-pasien')
            ->assertStatus(200)
            ->assertSee('Tambah Jadwal Visite Pasien')
            ->assertDontSee('Tambah Data Pasien Baru');

        $this->actingAs($this->adminUser)->patch("/dashboard/pasien/{$patient->id}", [
            'medical_record_no' => 'RM-TEST-999',
            'full_name' => 'Tn. Budi Santoso Update',
            'age_years' => 46,
            'care_type' => 'IGD',
            'location_label' => 'Ruang Marwa 302',
            'clinical_note' => 'Observasi lanjutan',
        ])->assertRedirect();

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'full_name' => 'Tn. Budi Santoso Update',
            'care_type' => 'IGD',
        ]);

        $this->actingAs($this->adminUser)->delete("/dashboard/pasien/{$patient->id}")->assertRedirect();
        $this->assertDatabaseMissing('patients', ['id' => $patient->id]);

        // Admin bisa kelola Jasmed (CRUD)
        $jasmedPatient = Patient::create([
            'medical_record_no' => 'RM-JASMED-001',
            'full_name' => 'Tn. Budi Santoso',
            'age_years' => 45,
            'care_type' => 'Rawat Inap',
            'location_label' => 'Ruang Shofa 201',
        ]);

        $this->actingAs($this->adminUser)->post('/dashboard/jasmed', [
            'doctor_id' => $this->doctor->id,
            'service_type' => 'Visite Rawat Inap',
            'patient_id' => $jasmedPatient->id,
            'amount' => 250000,
            'service_date' => date('Y-m-d'),
        ])->assertRedirect();

        $jasmed = JasmedItem::where('doctor_id', $this->doctor->id)
            ->where('service_type', 'Visite Rawat Inap')
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($this->adminUser)->patch("/dashboard/jasmed/{$jasmed->id}", [
            'doctor_id' => $this->doctor->id,
            'service_type' => 'Konsultasi Poliklinik',
            'patient_label' => 'Tn. Budi Santoso',
            'amount' => 300000,
            'service_date' => date('Y-m-d'),
            'status' => 'terverifikasi',
        ])->assertRedirect();

        $this->assertDatabaseHas('jasmed_items', [
            'id' => $jasmed->id,
            'service_type' => 'Konsultasi Poliklinik',
            'amount' => 300000,
            'status' => 'terverifikasi',
        ]);

        $this->actingAs($this->adminUser)->delete("/dashboard/jasmed/{$jasmed->id}")->assertRedirect();
        $this->assertSoftDeleted('jasmed_items', ['id' => $jasmed->id]);

        // Admin tidak dapat mengedit pengajuan cuti (PATCH dihapus), namun tetap bisa menghapus saat pending
        $leave = app(LeaveWorkflowService::class)->submit($this->doctor, [
            'leave_reason_category' => 'seminar',
            'start_date' => Carbon::now()->addDays(2)->toDateString(),
            'end_date' => Carbon::now()->addDays(3)->toDateString(),
            'poli_replacement_doctor_id' => $this->doctor->id,
            'igd_visite_replacement_doctor_id' => $this->doctor->id,
        ]);

        $this->actingAs($this->adminUser)->patch("/dashboard/cuti/{$leave->id}", [
            'leave_reason_category' => 'ibadah',
        ])->assertStatus(405);

        $this->actingAs($this->adminUser)->delete("/dashboard/cuti/{$leave->id}")->assertRedirect();
        $this->assertSoftDeleted('leave_requests', ['id' => $leave->id]);

        // Admin dengan permission leave:delete juga dapat menghapus cuti yang sudah disetujui, sedangkan Manajer/Direktur ditolak (403)
        $approvedLeave = app(LeaveWorkflowService::class)->submit($this->doctor, [
            'leave_reason_category' => 'seminar',
            'start_date' => Carbon::now()->addDays(5)->toDateString(),
            'end_date' => Carbon::now()->addDays(6)->toDateString(),
            'poli_replacement_doctor_id' => $this->doctor->id,
            'igd_visite_replacement_doctor_id' => $this->doctor->id,
        ]);
        $approvedLeave->update(['status' => 'disetujui']);

        $this->actingAs($this->manajerUser)->delete("/dashboard/cuti/{$approvedLeave->id}")->assertStatus(403);
        $this->actingAs($this->direkturUser)->delete("/dashboard/cuti/{$approvedLeave->id}")->assertStatus(403);
        $this->actingAs($this->adminUser)->delete("/dashboard/cuti/{$approvedLeave->id}")->assertRedirect();
        $this->assertSoftDeleted('leave_requests', ['id' => $approvedLeave->id]);
    }
}
