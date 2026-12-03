<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\LeaveAttachment;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiV1DoctorTest extends TestCase
{
    use DatabaseTransactions;

    protected User $doctorUser;
    protected Doctor $doctor;
    protected Doctor $replacementDoctor;
    protected User $manajerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->doctorUser = User::create([
            'name' => 'dr. Mobile API',
            'email' => 'mobile_doc@rsazra.co.id',
            'username' => 'mobile_doc',
            'password' => bcrypt('password123'),
        ]);
        $this->doctorUser->assignRole(UserRole::Doctor);

        $this->doctor = Doctor::create([
            'user_id' => $this->doctorUser->id,
            'doctor_code' => 'DR-API-01',
            'full_name' => 'dr. Mobile API, Sp.PD',
            'specialty' => 'Penyakit Dalam',
            'annual_leave_quota' => 10,
            'is_active' => true,
        ]);

        $repUser = User::create([
            'name' => 'dr. Pengganti API',
            'email' => 'rep_api@rsazra.co.id',
            'username' => 'rep_api',
            'password' => bcrypt('password123'),
        ]);
        $repUser->assignRole(UserRole::Doctor);

        $this->replacementDoctor = Doctor::create([
            'user_id' => $repUser->id,
            'doctor_code' => 'DR-API-02',
            'full_name' => 'dr. Pengganti API, Sp.PD',
            'specialty' => 'Penyakit Dalam',
            'annual_leave_quota' => 12,
            'is_active' => true,
        ]);

        $this->manajerUser = User::create([
            'name' => 'Manajer API Test',
            'email' => 'manajer_api@rsazra.co.id',
            'username' => 'manajer_api',
            'password' => bcrypt('password123'),
        ]);
        $this->manajerUser->assignRole(UserRole::Manajer);
    }

    public function test_unauthenticated_api_requests_return_401_json(): void
    {
        $this->getJson('/api/v1/visits')->assertStatus(401);
        $this->getJson('/api/v1/jasmed')->assertStatus(401);
        $this->getJson('/api/v1/leaves')->assertStatus(401);
    }

    public function test_dashboard_staff_can_login_for_dashboard_but_blocked_from_doctor_routes(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'login' => $this->manajerUser->username,
            'password' => 'password123',
        ]);
        $login->assertStatus(200);
        $this->assertContains('dashboard:view', $login->json('user.permissions'));

        Sanctum::actingAs($this->manajerUser);
        $this->getJson('/api/v1/visits')->assertStatus(403);
        $this->getJson('/api/v1/leaves')->assertStatus(403);
        $this->getJson('/api/v1/dashboard/leaves')->assertStatus(200);

        Sanctum::actingAs($this->doctorUser);
        $this->getJson('/api/v1/dashboard/leaves')->assertStatus(403);
    }

    public function test_doctor_can_login_and_submit_leave_via_api_v1(): void
    {
        $login = $this->postJson('/api/v1/auth/login', [
            'login' => $this->doctorUser->username,
            'password' => 'password123',
        ]);

        $login->assertStatus(200)
            ->assertJsonStructure(['success', 'token', 'user' => ['id', 'username', 'roles', 'permissions'], 'doctor' => ['id', 'doctor_code']]);

        $this->assertContains('portal:doctor', $login->json('user.permissions'));
        $this->assertContains('leave:create', $login->json('user.permissions'));

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('doctor.doctor_code', 'DR-API-01');

        // Uji simpan dan ambil skala font akun dokter
        $this->withToken($token)
            ->patchJson('/api/v1/account', ['font_scale' => 'extra_large'])
            ->assertStatus(200)
            ->assertJsonPath('data.font_scale', 'extra_large');

        $this->withToken($token)
            ->getJson('/api/v1/account')
            ->assertStatus(200)
            ->assertJsonPath('data.font_scale', 'extra_large');

        $submit = $this->withToken($token)
            ->postJson('/api/v1/leaves', [
                'start_date' => Carbon::now()->addDays(3)->toDateString(),
                'end_date' => Carbon::now()->addDays(4)->toDateString(),
                'leave_reason_category' => 'seminar',
                'poli_replacement_doctor_id' => $this->replacementDoctor->id,
                'igd_visite_replacement_doctor_id' => $this->replacementDoctor->id,
                'attachment' => UploadedFile::fake()->create('api_cuti.pdf', 80, 'application/pdf'),
            ]);

        $submit->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.approval_stage', 'level_1_review');

        $leaveId = $submit->json('data.id');

        // Uji Approval L1 (Manajer) & Approval L2 (Direktur) via API Dashboard
        Sanctum::actingAs($this->manajerUser);
        $this->postJson("/api/v1/dashboard/leaves/{$leaveId}/approve-l1")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $direktur = User::create([
            'name' => 'Direktur API Test',
            'email' => 'direktur_api@rsazra.co.id',
            'username' => 'direktur_api',
            'password' => bcrypt('password123'),
        ]);
        $direktur->assignRole(UserRole::Direktur);

        Sanctum::actingAs($direktur);
        $this->postJson("/api/v1/dashboard/leaves/{$leaveId}/approve-l2")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leaveId,
            'status' => 'disetujui',
            'approval_stage' => 'completed',
        ]);

        $attachment = LeaveAttachment::where('file_name', 'api_cuti.pdf')->latest('id')->first();
        if ($attachment) {
            @unlink(base_path('../../storage/bukti-cuti/' . $attachment->storage_key));
        }
    }
}
