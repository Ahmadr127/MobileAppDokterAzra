<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\LeaveRequest;
use App\Models\Doctor;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class DashboardLeavesAuthTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_is_redirected_to_dashboard_login_when_accessing_root(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/dasbor/masuk');
    }

    public function test_guest_is_redirected_to_dashboard_login_when_accessing_leaves_dashboard(): void
    {
        $response = $this->get('/dasbor/cuti');
        $response->assertRedirect('/dasbor/masuk');
    }

    public function test_guest_is_redirected_to_dashboard_login_when_accessing_jasmed_dashboard(): void
    {
        $response = $this->get('/dasbor/jasmed');
        $response->assertRedirect('/dasbor/masuk');
    }

    public function test_approver_l1_can_access_leaves_dashboard_without_errors(): void
    {
        $user = User::where('role', 'approver_l1')->first();
        if (!$user) {
            $user = User::create([
                'name' => 'SDM Test',
                'email' => 'sdm_test@rsazra.co.id',
                'username' => 'sdm_test',
                'password' => bcrypt('password'),
                'role' => 'approver_l1',
            ]);
        }

        $response = $this->actingAs($user)->get('/dasbor/cuti');
        $response->assertStatus(200);
        $response->assertSee('Persetujuan Cuti Dokter');
        $response->assertSee('azraConfirmModal');
        $response->assertSee('data-confirm', false);
    }

    public function test_approver_l2_can_access_leaves_dashboard_without_errors(): void
    {
        $user = User::where('role', 'approver_l2')->first();
        if (!$user) {
            $user = User::create([
                'name' => 'Direksi Test',
                'email' => 'direksi_test@rsazra.co.id',
                'username' => 'direksi_test',
                'password' => bcrypt('password'),
                'role' => 'approver_l2',
            ]);
        }

        $response = $this->actingAs($user)->get('/dasbor/cuti');
        $response->assertStatus(200);
        $response->assertSee('Persetujuan Cuti Dokter');
        $response->assertSee('azraConfirmModal');
        $response->assertSee('data-confirm', false);
    }

    public function test_keuangan_can_access_jasmed_dashboard_without_errors(): void
    {
        $user = User::where('role', 'admin_keuangan')->first();
        if (!$user) {
            $user = User::create([
                'name' => 'Keuangan Test',
                'email' => 'keuangan_test@rsazra.co.id',
                'username' => 'keuangan_test',
                'password' => bcrypt('password'),
                'role' => 'admin_keuangan',
            ]);
        }

        $response = $this->actingAs($user)->get('/dasbor/jasmed');
        $response->assertStatus(200);
        $response->assertSee('Manajemen Real Bill Jasmed');
    }
}
