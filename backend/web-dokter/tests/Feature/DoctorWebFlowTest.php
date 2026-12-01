<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Doctor;
use App\Models\PatientVisit;
use App\Models\LeaveRequest;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class DoctorWebFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctorUser;
    protected Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->doctorUser = User::where('role', 'doctor')->first();
        $this->doctor = $this->doctorUser->doctor;
    }

    public function test_splash_and_onboarding_pages_render()
    {
        $splash = $this->get('/splash');
        $splash->assertStatus(200);
        $splash->assertSee('DokterAzra');
        $splash->assertSee('Portal Mobile Dokter RS Azra Bogor');

        $onboarding = $this->get('/onboarding');
        $onboarding->assertStatus(200);
        $onboarding->assertSee('Real Pasien App');
        $onboarding->assertSee('Lanjut');
        $onboarding->assertSee('Lewati');
    }

    public function test_login_page_renders_successfully()
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk Portal Dokter');
    }

    public function test_doctor_can_login_and_access_beranda()
    {
        $response = $this->post('/login', [
            'login' => $this->doctorUser->username,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/beranda');

        $beranda = $this->actingAs($this->doctorUser)->get('/beranda');
        $beranda->assertStatus(200);
        $beranda->assertSee($this->doctor->full_name);
        $beranda->assertSee('RINGKASAN HARI INI');
        $beranda->assertSee('INFORMASI RUMAH SAKIT AZRA');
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
        $akun->assertDontSee('Status Dokter');
        $akun->assertDontSee('Tampilan & Tema');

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
        \App\Models\Notification::create([
            'doctor_id' => $this->doctor->id,
            'category' => 'jasmed',
            'title' => 'Jasmed Terverifikasi',
            'body' => 'Rincian jasa medis telah terverifikasi.',
            'is_read' => false,
        ]);

        $all = $this->actingAs($this->doctorUser)->get('/notifikasi');
        $all->assertStatus(200);
        $all->assertSee('Pusat Notifikasi');
        $all->assertSee('Semua');
        $all->assertSee('Visite');
        $all->assertSee('Jasmed');

        $jasmedOnly = $this->actingAs($this->doctorUser)->get('/notifikasi?category=jasmed');
        $jasmedOnly->assertStatus(200);
        $jasmedOnly->assertSee('Jasa Medis');
    }

    public function test_leave_create_page_renders_and_submits_leave_request()
    {
        $cutiIndex = $this->actingAs($this->doctorUser)->get('/cuti');
        $cutiIndex->assertStatus(200);
        $cutiIndex->assertSee('Ajukan Cuti Baru');

        $form = $this->actingAs($this->doctorUser)->get('/cuti/ajukan');
        $form->assertStatus(200);
        $form->assertSee('Formulir Pengajuan Cuti');
        $form->assertSee('Alasan Lainnya');
        $form->assertSee('UNGGAH BERKAS BUKTI / SURAT');
        $form->assertSee('data-confirm', false);

        $otherDoctor = Doctor::where('id', '!=', $this->doctor->id)->first();

        $response = $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => date('Y-m-d', strtotime('+5 days')),
            'end_date' => date('Y-m-d', strtotime('+7 days')),
            'leave_reason_category' => 'lainnya',
            'custom_leave_reason' => 'Simposium Kardiologi Nasional',
            'poli_replacement_doctor_id' => $otherDoctor->id,
            'igd_visite_replacement_doctor_id' => $otherDoctor->id,
        ]);

        $response->assertRedirect('/cuti');
        $this->assertDatabaseHas('leave_requests', [
            'doctor_id' => $this->doctor->id,
            'status' => 'pending',
            'approval_stage' => 'level_1_review',
            'leave_reason_category' => 'lainnya',
        ]);
    }

    public function test_doctor_can_complete_patient_visit()
    {
        $visit = PatientVisit::where('doctor_id', $this->doctor->id)
            ->where('visit_status', 'belum_visit')
            ->first();

        if ($visit) {
            $response = $this->actingAs($this->doctorUser)
                ->patch("/visit/{$visit->id}/selesai");

            $response->assertRedirect();
            $this->assertDatabaseHas('patient_visits', [
                'id' => $visit->id,
                'visit_status' => 'sudah_visit',
            ]);
        }
    }

    public function test_api_endpoints_return_json_for_mobile_client()
    {
        $response = $this->getJson('/api/v1/visits');
        $response->assertStatus(200);
        $response->assertJsonStructure(['success', 'data']);

        $jasmedResponse = $this->getJson('/api/v1/jasmed');
        $jasmedResponse->assertStatus(200);
        $jasmedResponse->assertJsonStructure(['success', 'data']);
    }
}
