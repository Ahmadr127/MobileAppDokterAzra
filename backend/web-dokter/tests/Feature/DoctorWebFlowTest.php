<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Doctor;
use App\Models\PatientVisit;
use App\Models\LeaveRequest;
use App\Models\Notification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Carbon\Carbon;

class DoctorWebFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctorUser;
    protected Doctor $doctor;
    protected User $manajerUser;
    protected User $direkturUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->doctorUser = User::create([
            'name' => 'dr. Andi Pratama, Sp.PD',
            'email' => 'dokter_test@rsazra.co.id',
            'username' => 'dokter_test',
            'password' => bcrypt('password123'),
            'role' => 'doctor',
        ]);

        $this->doctor = Doctor::create([
            'user_id' => $this->doctorUser->id,
            'doctor_code' => 'DR-TEST-01',
            'full_name' => 'dr. Andi Pratama, Sp.PD',
            'specialty' => 'Penyakit Dalam',
            'annual_leave_quota' => 12,
            'is_active' => true,
        ]);

        $this->manajerUser = User::create([
            'name' => 'Manajer Test',
            'email' => 'manajer_test@rsazra.co.id',
            'username' => 'manajer_test',
            'password' => bcrypt('password123'),
            'role' => 'manajer',
        ]);

        $this->direkturUser = User::create([
            'name' => 'Direktur Test',
            'email' => 'direktur_test@rsazra.co.id',
            'username' => 'direktur_test',
            'password' => bcrypt('password123'),
            'role' => 'direktur',
        ]);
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

        // Login sebagai Manajer -> ke /dasbor/cuti
        $this->post('/login', [
            'username' => $this->manajerUser->username,
            'password' => 'password123',
        ])->assertRedirect('/dasbor/cuti');
        $this->post('/logout');

        // Login sebagai Direktur -> ke /dasbor/cuti
        $this->post('/login', [
            'username' => $this->direkturUser->username,
            'password' => 'password123',
        ])->assertRedirect('/dasbor/cuti');
    }

    public function test_rbac_three_roles_enforcement()
    {
        // Dokter tidak boleh akses /dasbor/*
        $this->actingAs($this->doctorUser)->get('/dasbor/cuti')->assertStatus(403);
        $this->actingAs($this->doctorUser)->get('/dasbor/jasmed')->assertStatus(403);
        $this->actingAs($this->doctorUser)->get('/dasbor/jadwal-pasien')->assertStatus(403);

        // Manajer & Direktur tidak boleh akses /beranda (portal dokter)
        $this->actingAs($this->manajerUser)->get('/beranda')->assertStatus(403);
        $this->actingAs($this->direkturUser)->get('/beranda')->assertStatus(403);

        // Keduanya bisa akses cuti, jasmed, dan jadwal pasien; fitur pengumuman sudah dihapus (404)
        foreach ([$this->manajerUser, $this->direkturUser] as $staff) {
            $this->actingAs($staff)->get('/dasbor/cuti')->assertStatus(200);
            $this->actingAs($staff)->get('/dasbor/jasmed')->assertStatus(200);
            $this->actingAs($staff)->get('/dasbor/jadwal-pasien')->assertStatus(200);
            $this->actingAs($staff)->get('/dasbor/pengumuman')->assertStatus(404);
        }

        // Beranda dokter tidak lagi menampilkan Informasi RS Azra dan memiliki fitur cepat ajukan cuti
        $this->actingAs($this->doctorUser)->get('/beranda')
            ->assertStatus(200)
            ->assertDontSee('INFORMASI RUMAH SAKIT AZRA')
            ->assertSee('Ajukan Cuti Sekarang')
            ->assertSee(route('leaves.create'));

        // Buat pengajuan cuti untuk uji approval berjenjang L1 (Manajer) -> L2 (Direktur)
        $otherDoctor = Doctor::where('id', '!=', $this->doctor->id)->first();
        if (!$otherDoctor) {
            $u2 = User::create([
                'name' => 'dr. Pengganti Test 2',
                'email' => 'pengganti_test2@rsazra.co.id',
                'username' => 'pengganti_test2',
                'password' => bcrypt('password123'),
                'role' => 'doctor',
            ]);
            $otherDoctor = Doctor::create([
                'user_id' => $u2->id,
                'doctor_code' => 'DR-TEST2',
                'full_name' => 'dr. Pengganti Test 2, Sp.B',
                'specialty' => 'Bedah',
                'annual_leave_quota' => 12,
                'is_active' => true,
            ]);
        }
        if (!$otherDoctor) {
            $u2 = User::create([
                'name' => 'dr. Pengganti Test',
                'email' => 'pengganti_test@rsazra.co.id',
                'username' => 'pengganti_test',
                'password' => bcrypt('password123'),
                'role' => 'doctor',
            ]);
            $otherDoctor = Doctor::create([
                'user_id' => $u2->id,
                'doctor_code' => 'DR-TEST',
                'full_name' => 'dr. Pengganti Test, Sp.A',
                'specialty' => 'Anak',
                'annual_leave_quota' => 12,
                'is_active' => true,
            ]);
        }
        $leave = LeaveRequest::create([
            'doctor_id' => $this->doctor->id,
            'leave_reason_category' => 'seminar',
            'start_date' => Carbon::now()->addDays(3)->toDateString(),
            'end_date' => Carbon::now()->addDays(4)->toDateString(),
            'duration_days' => 2,
            'poli_replacement_doctor_id' => $otherDoctor->id,
            'igd_visite_replacement_doctor_id' => $otherDoctor->id,
            'status' => 'pending',
            'approval_stage' => 'level_1_review',
            'submitted_at' => Carbon::now(),
        ]);

        // Direktur tidak boleh approve L1
        $this->actingAs($this->direkturUser)->post("/dasbor/cuti/{$leave->id}/setujui-l1")->assertStatus(403);

        // Manajer tidak boleh approve L2
        $this->actingAs($this->manajerUser)->post("/dasbor/cuti/{$leave->id}/setujui-l2")->assertStatus(403);

        // Manajer approve L1 -> lolos ke level_2_review
        $this->actingAs($this->manajerUser)->post("/dasbor/cuti/{$leave->id}/setujui-l1")->assertRedirect();
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'approval_stage' => 'level_2_review',
        ]);

        // Setelah L1 disetujui, Direktur approve L2 -> selesai & disetujui
        $this->actingAs($this->direkturUser)->post("/dasbor/cuti/{$leave->id}/setujui-l2")->assertRedirect();
        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'disetujui',
            'approval_stage' => 'completed',
        ]);
    }

    public function test_doctor_account_page_renders_profile_and_updates_preferences()
    {
        $akun = $this->actingAs($this->doctorUser)->get('/akun');
        $akun->assertStatus(200);
        $akun->assertSee($this->doctor->full_name);
        $akun->assertSee('Skala Font Aplikasi');
        $akun->assertSee('Sembunyikan Nominal Jasmed');
        $akun->assertSee('azraConfirmModal');
        $akun->assertSee('data-confirm', false);
        $akun->assertDontSee('Sisa Kuota Cuti');

        $update = $this->actingAs($this->doctorUser)->patch('/akun', [
            'font_scale' => 'large',
            'hide_jasmed_amount' => '1',
            'reminder_lead_minutes' => '45',
        ]);
        $update->assertRedirect();

        $this->assertDatabaseHas('doctor_settings', [
            'doctor_id' => $this->doctor->id,
            'font_scale' => 'large',
            'hide_jasmed_amount' => 1,
            'reminder_lead_minutes' => 45,
        ]);
    }

    public function test_notifications_filter_works_by_category()
    {
        Notification::create([
            'doctor_id' => $this->doctor->id,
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
        $cutiIndex->assertDontSee('Sisa Kuota');
        $cutiIndex->assertDontSee('Total Kuota');

        $otherDoctor = Doctor::where('id', '!=', $this->doctor->id)->first();
        if (!$otherDoctor) {
            $u2 = User::create([
                'name' => 'dr. Pengganti Test 2',
                'email' => 'pengganti_test2@rsazra.co.id',
                'username' => 'pengganti_test2',
                'password' => bcrypt('password123'),
                'role' => 'doctor',
            ]);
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
                'role' => 'doctor',
            ]);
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
        $form->assertSee('<option value="">-</option>', false);
        $form->assertDontSee('Sisa:');
        $form->assertDontSee('Selamat Bertugas,');
        $form->assertDontSee('Beranda');
        $form->assertSee('min="' . date('Y-m-d', strtotime('+1 day')) . '"', false);
        // Nama dokter pengganti tampil tanpa spesialisasi dalam tanda kurung
        $form->assertSee($otherDoctor->full_name);
        $form->assertDontSee($otherDoctor->full_name . ' (' . $otherDoctor->specialty . ')');

        $fakePdf = UploadedFile::fake()->create('surat_seminar.pdf', 120, 'application/pdf');

        // Tanggal cuti harus dimulai dari H+1 (hari ini ditolak)
        $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+1 day')),
            'leave_reason_category' => 'seminar',
            'poli_replacement_doctor_id' => $otherDoctor->id,
            'igd_visite_replacement_doctor_id' => $otherDoctor2->id,
            'attachment' => $fakePdf,
        ])->assertSessionHasErrors('start_date');

        // Dokter pengganti boleh sama untuk Poli dan IGD & Visite
        $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => date('Y-m-d', strtotime('+2 days')),
            'end_date' => date('Y-m-d', strtotime('+3 days')),
            'leave_reason_category' => 'seminar',
            'poli_replacement_doctor_id' => $otherDoctor->id,
            'igd_visite_replacement_doctor_id' => $otherDoctor->id,
            'attachment' => UploadedFile::fake()->create('surat_double.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('leaves.index'));

        $response = $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => date('Y-m-d', strtotime('+5 days')),
            'end_date' => date('Y-m-d', strtotime('+7 days')),
            'leave_reason_category' => 'lainnya',
            'custom_leave_reason' => 'Simposium Kardiologi Nasional',
            'poli_replacement_doctor_id' => $otherDoctor->id,
            'igd_visite_replacement_doctor_id' => $otherDoctor2->id,
            'attachment' => $fakePdf,
        ]);

        $response->assertRedirect('/cuti');
        $this->assertDatabaseHas('leave_requests', [
            'doctor_id' => $this->doctor->id,
            'duration_days' => 3,
            'status' => 'pending',
            'approval_stage' => 'level_1_review',
            'leave_reason_category' => 'lainnya',
        ]);
        $this->assertDatabaseHas('leave_attachments', [
            'file_name' => 'surat_seminar.pdf',
        ]);

        // Bersihkan file uji dari folder storage/bukti-cuti
        $attachment = \App\Models\LeaveAttachment::where('file_name', 'surat_seminar.pdf')->latest('id')->first();
        if ($attachment) {
            @unlink(base_path('../../storage/bukti-cuti/' . $attachment->storage_key));
        }
    }

    public function test_api_endpoints_return_json_for_mobile_client()
    {
        $this->getJson('/api/v1/visits')->assertStatus(200)->assertJsonStructure(['success', 'data']);
        $this->getJson('/api/v1/jasmed')->assertStatus(200)->assertJsonStructure(['success', 'data']);
    }

    public function test_dashboard_master_data_crud_for_doctor_patient_and_jasmed()
    {
        // Dokter diblokir
        $this->actingAs($this->doctorUser)->get('/dasbor/dokter')->assertStatus(403);
        $this->actingAs($this->doctorUser)->post('/dasbor/pasien', [])->assertStatus(403);
        $this->actingAs($this->doctorUser)->post('/dasbor/jasmed', [])->assertStatus(403);

        // Manajer / Direktur bisa buka Data Dokter dan tambah Dokter baru
        $this->actingAs($this->manajerUser)->get('/dasbor/dokter')
            ->assertStatus(200)
            ->assertSee('Daftarkan Akun Dokter Baru');

        $this->actingAs($this->manajerUser)->post('/dasbor/dokter', [
            'full_name' => 'dr. Rina Kusuma, Sp.A',
            'specialty' => 'Spesialis Anak',
            'doctor_code' => 'DR-999',
            'username' => 'dr_rina_test',
            'email' => 'rina_test@rsazra.co.id',
            'password' => 'password123',
        ])->assertRedirect();

        $this->assertDatabaseHas('doctors', ['doctor_code' => 'DR-999']);
        $this->assertDatabaseHas('users', ['username' => 'dr_rina_test', 'role' => 'doctor']);

        // Manajer bisa tambah Pasien baru
        $this->actingAs($this->manajerUser)->post('/dasbor/pasien', [
            'medical_record_no' => 'RM-TEST-999',
            'full_name' => 'Tn. Budi Santoso',
            'age_years' => 45,
            'care_type' => 'Rawat Inap',
            'location_label' => 'Ruang Shofa 201',
            'clinical_note' => 'Observasi',
        ])->assertRedirect();

        $this->assertDatabaseHas('patients', ['medical_record_no' => 'RM-TEST-999']);

        $patient = \App\Models\Patient::where('medical_record_no', 'RM-TEST-999')->first();

        // Daftar pasien tampil di halaman Data Pasien (/dasbor/pasien) dan bisa diubah serta dihapus
        $this->actingAs($this->manajerUser)->get('/dasbor/pasien')
            ->assertStatus(200)
            ->assertSee('Daftar Pasien Terdaftar')
            ->assertSee('Tn. Budi Santoso')
            ->assertSee('RM-TEST-999')
            ->assertDontSee('Menu Utama')
            ->assertDontSee('Administrasi');

        // Halaman Jadwal Pasien terpisah dari tabel master pasien
        $this->actingAs($this->manajerUser)->get('/dasbor/jadwal-pasien')
            ->assertStatus(200)
            ->assertSee('Tambah Jadwal Visite Pasien')
            ->assertDontSee('Tambah Data Pasien Baru');

        $this->actingAs($this->manajerUser)->patch("/dasbor/pasien/{$patient->id}", [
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
            'location_label' => 'Ruang Marwa 302',
        ]);

        $this->actingAs($this->manajerUser)->delete("/dasbor/pasien/{$patient->id}")->assertRedirect();
        $this->assertDatabaseMissing('patients', ['id' => $patient->id]);

        // Direktur bisa tambah tagihan Jasmed baru
        $this->actingAs($this->direkturUser)->post('/dasbor/jasmed', [
            'doctor_id' => $this->doctor->id,
            'service_type' => 'Visite Rawat Inap',
            'patient_label' => 'Tn. Budi Santoso',
            'amount' => 250000,
            'service_date' => date('Y-m-d'),
        ])->assertRedirect();

        $this->assertDatabaseHas('jasmed_items', [
            'doctor_id' => $this->doctor->id,
            'service_type' => 'Visite Rawat Inap',
            'amount' => 250000,
            'status' => 'pending',
        ]);

        // Uji Ubah & Hapus Jasmed
        $jasmed = \App\Models\JasmedItem::where('doctor_id', $this->doctor->id)
            ->where('service_type', 'Visite Rawat Inap')
            ->latest('id')
            ->first();

        $this->actingAs($this->manajerUser)->patch("/dasbor/jasmed/{$jasmed->id}", [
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

        $this->actingAs($this->direkturUser)->delete("/dasbor/jasmed/{$jasmed->id}")->assertRedirect();
        $this->assertDatabaseMissing('jasmed_items', ['id' => $jasmed->id]);

        // Uji Ubah & Hapus Cuti di Dashboard
        $leave = LeaveRequest::create([
            'doctor_id' => $this->doctor->id,
            'leave_reason_category' => 'seminar',
            'start_date' => Carbon::now()->addDays(2)->toDateString(),
            'end_date' => Carbon::now()->addDays(3)->toDateString(),
            'duration_days' => 2,
            'poli_replacement_doctor_id' => $this->doctor->id,
            'igd_visite_replacement_doctor_id' => $this->doctor->id,
            'status' => 'pending',
            'approval_stage' => 'level_1_review',
            'submitted_at' => Carbon::now(),
        ]);

        $this->actingAs($this->manajerUser)->patch("/dasbor/cuti/{$leave->id}", [
            'start_date' => Carbon::now()->addDays(2)->toDateString(),
            'end_date' => Carbon::now()->addDays(5)->toDateString(),
            'leave_reason_category' => 'ibadah',
            'poli_replacement_doctor_id' => $this->doctor->id,
            'igd_visite_replacement_doctor_id' => $this->doctor->id,
            'reviewer_note' => 'Diubah jadwalnya',
        ])->assertRedirect();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'duration_days' => 4,
            'leave_reason_category' => 'ibadah',
        ]);

        $this->actingAs($this->direkturUser)->delete("/dasbor/cuti/{$leave->id}")->assertRedirect();
        $this->assertDatabaseMissing('leave_requests', ['id' => $leave->id]);
    }
}
