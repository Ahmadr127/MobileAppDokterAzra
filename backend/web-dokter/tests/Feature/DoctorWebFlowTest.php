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

    public function test_doctor_can_submit_leave_request()
    {
        $otherDoctor = Doctor::where('id', '!=', $this->doctor->id)->first();

        $response = $this->actingAs($this->doctorUser)->post('/cuti', [
            'start_date' => date('Y-m-d', strtotime('+5 days')),
            'end_date' => date('Y-m-d', strtotime('+7 days')),
            'leave_reason_category' => 'seminar',
            'custom_leave_reason' => 'Simposium Kardiologi Nasional',
            'poli_replacement_doctor_id' => $otherDoctor->id,
            'igd_visite_replacement_doctor_id' => $otherDoctor->id,
        ]);

        $response->assertRedirect('/cuti');
        $this->assertDatabaseHas('leave_requests', [
            'doctor_id' => $this->doctor->id,
            'status' => 'pending',
            'approval_stage' => 'level_1_review',
        ]);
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
