<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\LeaveRequest;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class DashboardLeavesAuthTest extends TestCase
{
    use DatabaseTransactions;

    private function getOrCreateUser(string $role, string $username): User
    {
        return User::where('role', $role)->first() ?? User::create([
            'name' => strtoupper($role) . ' Test',
            'email' => $username . '@rsazra.co.id',
            'username' => $username,
            'password' => bcrypt('password'),
            'role' => $role,
        ]);
    }

    public function test_guest_is_redirected_to_dashboard_login_when_accessing_root(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/dasbor/masuk');
    }

    public function test_guest_is_redirected_to_dashboard_login_when_accessing_protected_routes(): void
    {
        $this->get('/dasbor/cuti')->assertRedirect('/dasbor/masuk');
        $this->get('/dasbor/jasmed')->assertRedirect('/dasbor/masuk');
        $this->get('/dasbor/pengumuman')->assertRedirect('/dasbor/masuk');
        $this->get('/dasbor/jadwal-pasien')->assertRedirect('/dasbor/masuk');
        $this->get('/dasbor/catatan-audit')->assertRedirect('/dasbor/masuk');
    }

    public function test_approver_l1_rbac_restrictions(): void
    {
        $l1 = $this->getOrCreateUser('approver_l1', 'l1_rbac_test');

        // Diizinkan akses cuti, menu lain disembunyikan
        $cuti = $this->actingAs($l1)->get('/dasbor/cuti');
        $cuti->assertStatus(200);
        $cuti->assertSee('Persetujuan Cuti Dokter');
        $cuti->assertSee('azraConfirmModal');
        $cuti->assertSee('data-confirm', false);
        $cuti->assertDontSee('Manajemen Jasmed');
        $cuti->assertDontSee('Jadwal Pasien');
        $cuti->assertDontSee('Pengumuman RS');
        $cuti->assertDontSee('Catatan Audit Sistem');

        // Diblokir 403 dari modul lain
        $this->actingAs($l1)->get('/dasbor/jasmed')->assertStatus(403);
        $this->actingAs($l1)->get('/dasbor/pengumuman')->assertStatus(403);
        $this->actingAs($l1)->get('/dasbor/jadwal-pasien')->assertStatus(403);
        $this->actingAs($l1)->get('/dasbor/catatan-audit')->assertStatus(403);

        // Tidak boleh melakukan approve L2
        $this->actingAs($l1)->post('/dasbor/cuti/1/setujui-l2')->assertStatus(403);
    }

    public function test_approver_l2_rbac_permissions_and_restrictions(): void
    {
        $l2 = $this->getOrCreateUser('approver_l2', 'l2_rbac_test');

        // Diizinkan akses cuti, pengumuman, dan jadwal pasien
        $this->actingAs($l2)->get('/dasbor/cuti')->assertStatus(200);
        $this->actingAs($l2)->get('/dasbor/pengumuman')->assertStatus(200);
        $this->actingAs($l2)->get('/dasbor/jadwal-pasien')
            ->assertStatus(200)
            ->assertSee('Pengaturan Jadwal Visite Pasien RS Azra');

        // Diblokir 403 dari jasmed, catatan audit, dan approve L1
        $this->actingAs($l2)->get('/dasbor/jasmed')->assertStatus(403);
        $this->actingAs($l2)->get('/dasbor/catatan-audit')->assertStatus(403);
        $this->actingAs($l2)->post('/dasbor/cuti/1/setujui-l1')->assertStatus(403);
    }

    public function test_keuangan_rbac_restrictions_and_default_redirect(): void
    {
        $keuangan = $this->getOrCreateUser('admin_keuangan', 'keuangan_rbac_test');

        // Root mengarahkan keuangan langsung ke jasmed
        $this->actingAs($keuangan)->get('/')->assertRedirect('/dasbor/jasmed');

        // Diizinkan akses jasmed, menu lain disembunyikan
        $jasmed = $this->actingAs($keuangan)->get('/dasbor/jasmed');
        $jasmed->assertStatus(200);
        $jasmed->assertSee('Manajemen Real Bill Jasmed');
        $jasmed->assertDontSee('Persetujuan Cuti Dokter');
        $jasmed->assertDontSee('Jadwal Pasien');
        $jasmed->assertDontSee('Pengumuman RS');
        $jasmed->assertDontSee('Catatan Audit Sistem');

        // Diblokir 403 dari modul lain
        $this->actingAs($keuangan)->get('/dasbor/cuti')->assertStatus(403);
        $this->actingAs($keuangan)->get('/dasbor/pengumuman')->assertStatus(403);
        $this->actingAs($keuangan)->get('/dasbor/jadwal-pasien')->assertStatus(403);
        $this->actingAs($keuangan)->get('/dasbor/catatan-audit')->assertStatus(403);
    }

    public function test_super_admin_can_access_all_dashboard_modules(): void
    {
        $admin = $this->getOrCreateUser('super_admin', 'superadmin_rbac_test');

        $this->actingAs($admin)->get('/dasbor/cuti')->assertStatus(200);
        $this->actingAs($admin)->get('/dasbor/jasmed')->assertStatus(200);
        $this->actingAs($admin)->get('/dasbor/pengumuman')->assertStatus(200);
        $this->actingAs($admin)->get('/dasbor/jadwal-pasien')->assertStatus(200);
        $this->actingAs($admin)->get('/dasbor/catatan-audit')->assertStatus(200);
    }
}
