<?php

namespace Tests\Feature;

use App\Enums\PermissionName;
use App\Enums\UserRole;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminUserRoleManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;
    protected User $manajerUser;
    protected User $direkturUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->adminUser = User::create([
            'name' => 'Admin RBAC Test',
            'email' => 'admin_mgmt@rsazra.co.id',
            'username' => 'admin_mgmt',
            'password' => bcrypt('password123'),
        ]);
        $this->adminUser->assignRole(UserRole::Admin);

        $this->manajerUser = User::create([
            'name' => 'Manajer RBAC Test',
            'email' => 'manajer_mgmt@rsazra.co.id',
            'username' => 'manajer_mgmt',
            'password' => bcrypt('password123'),
        ]);
        $this->manajerUser->assignRole(UserRole::Manajer);

        $this->direkturUser = User::create([
            'name' => 'Direktur RBAC Test',
            'email' => 'direktur_mgmt@rsazra.co.id',
            'username' => 'direktur_mgmt',
            'password' => bcrypt('password123'),
        ]);
        $this->direkturUser->assignRole(UserRole::Direktur);
    }

    public function test_non_admin_cannot_access_user_or_role_management(): void
    {
        foreach ([$this->manajerUser, $this->direkturUser] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get('/dashboard/roles')->assertStatus(403);
            $this->actingAs($nonAdmin)->post('/dashboard/roles', [])->assertStatus(403);
            $this->actingAs($nonAdmin)->get('/dashboard/users')->assertStatus(403);
            $this->actingAs($nonAdmin)->post('/dashboard/users', [])->assertStatus(403);
        }
    }

    public function test_admin_can_create_custom_role_with_auto_slug_and_enforce_granular_permissions(): void
    {
        $dashboardPerm = Permission::where('name', PermissionName::DashboardView->value)->firstOrFail();
        $jasmedViewPerm = Permission::where('name', PermissionName::JasmedView->value)->firstOrFail();

        // 1. Admin buat role custom tanpa input slug manual -> auto-slug "staf_keuangan_unit"
        $this->actingAs($this->adminUser)->post('/dashboard/roles', [
            'display_name' => 'Staf Keuangan Unit',
            'description' => 'Read-only jasmed',
            'permissions' => [$dashboardPerm->id, $jasmedViewPerm->id],
        ])->assertRedirect();

        $customRole = Role::where('name', 'staf_keuangan_unit')->firstOrFail();
        $this->assertCount(2, $customRole->permissions);

        // 1b. Nama tampilan sama -> auto-slug unik "staf_keuangan_unit_2"
        $this->actingAs($this->adminUser)->post('/dashboard/roles', [
            'display_name' => 'Staf Keuangan Unit',
            'description' => 'Duplikat untuk uji slug unik',
            'permissions' => [$dashboardPerm->id],
        ])->assertRedirect();

        $duplicateRole = Role::where('name', 'staf_keuangan_unit_2')->firstOrFail();
        $this->actingAs($this->adminUser)->delete("/dashboard/roles/{$duplicateRole->id}")->assertRedirect();

        // 2. Admin buat user baru dengan role custom read-only jasmed
        $this->actingAs($this->adminUser)->post('/dashboard/users', [
            'name' => 'Staf Keuangan Baru',
            'nik' => '3201010101018001',
            'username' => 'keuangan_baru',
            'email' => 'keuangan_baru@rsazra.co.id',
            'password' => 'password123',
            'roles' => [$customRole->id],
        ])->assertRedirect();

        $newUser = User::where('username', 'keuangan_baru')->firstOrFail();

        // 3. User baru bisa akses GET /dashboard & GET /dashboard/jasmed (tanpa tombol Tambah/Edit), tetapi POST /dashboard/jasmed 403 (read-only)
        $this->actingAs($newUser)->get('/dashboard')->assertStatus(200);
        $this->actingAs($newUser)->get('/dashboard/jasmed')
            ->assertStatus(200)
            ->assertDontSee('Tambah Jasmed')
            ->assertDontSee('id="createJasmedModal"', false)
            ->assertDontSee('id="editJasmedModal"', false);
        $this->actingAs($newUser)->post('/dashboard/jasmed', [])->assertStatus(403);
        $this->actingAs($newUser)->get('/dashboard/roles')->assertStatus(403);
        $this->actingAs($newUser)->get('/dashboard/cuti')->assertStatus(403);

        // 4. Role custom yang masih dipakai user tidak bisa dihapus
        $this->actingAs($this->adminUser)->delete("/dashboard/roles/{$customRole->id}")->assertSessionHasErrors('role');

        // 5. Setelah user dihapus, role custom bisa dihapus
        $this->actingAs($this->adminUser)->delete("/dashboard/users/{$newUser->id}")->assertRedirect();
        $this->actingAs($this->adminUser)->delete("/dashboard/roles/{$customRole->id}")->assertRedirect();
        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }

    public function test_admin_creating_doctor_user_automatically_creates_doctor_profile(): void
    {
        $doctorRole = Role::where('name', UserRole::Doctor->value)->firstOrFail();

        $this->actingAs($this->adminUser)->post('/dashboard/users', [
            'name' => 'dr. Maya Sari, Sp.OG',
            'nik' => '3201010101018002',
            'username' => 'dr_maya_test',
            'email' => 'maya_test@rsazra.co.id',
            'password' => 'password123',
            'roles' => [$doctorRole->id],
            'doctor_code' => 'AZ-SP-OG99',
            'specialty' => 'Spesialis Kebidanan & Kandungan',
            'annual_leave_quota' => 14,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['username' => 'dr_maya_test']);
        $this->assertDatabaseHas('doctors', [
            'doctor_code' => 'AZ-SP-OG99',
            'specialty' => 'Spesialis Kebidanan & Kandungan',
            'annual_leave_quota' => 14,
        ]);
    }

    public function test_anti_lockout_protections_for_system_roles_and_self_account(): void
    {
        $adminRole = Role::where('name', UserRole::Admin->value)->firstOrFail();
        $manajerRole = Role::where('name', UserRole::Manajer->value)->firstOrFail();

        // Role sistem tidak bisa dihapus
        $this->actingAs($this->adminUser)->delete("/dashboard/roles/{$adminRole->id}")->assertSessionHasErrors('role');
        $this->actingAs($this->adminUser)->delete("/dashboard/roles/{$manajerRole->id}")->assertSessionHasErrors('role');

        // Update role admin dengan permissions kosong tetap mempertahankan permission inti RBAC
        $this->actingAs($this->adminUser)->patch("/dashboard/roles/{$adminRole->id}", [
            'display_name' => 'Admin',
            'description' => 'Updated',
            'permissions' => [],
        ])->assertRedirect();

        $adminRole->refresh();
        $permNames = $adminRole->permissions()->pluck('name')->all();
        $this->assertContains(PermissionName::DashboardView->value, $permNames);
        $this->assertContains(PermissionName::UserView->value, $permNames);
        $this->assertContains(PermissionName::UserEdit->value, $permNames);
        $this->assertContains(PermissionName::RoleView->value, $permNames);
        $this->assertContains(PermissionName::RoleEdit->value, $permNames);

        // Admin tidak boleh menghapus akun dirinya sendiri atau mencabut role admin dari dirinya sendiri
        $this->actingAs($this->adminUser)->delete("/dashboard/users/{$this->adminUser->id}")->assertSessionHasErrors('user');
        $this->actingAs($this->adminUser)->patch("/dashboard/users/{$this->adminUser->id}", [
            'name' => $this->adminUser->name,
            'username' => $this->adminUser->username,
            'email' => $this->adminUser->email,
            'roles' => [$manajerRole->id],
        ])->assertSessionHasErrors('roles');
    }

    public function test_full_page_role_and_user_forms_and_lazy_role_options_endpoint(): void
    {
        $adminRole = Role::where('name', UserRole::Admin->value)->firstOrFail();

        // Admin dapat membuka halaman full-page create & edit untuk Role & User
        $this->actingAs($this->adminUser)->get('/dashboard/roles/create')->assertStatus(200)->assertSee('Buat Role Baru');
        $this->actingAs($this->adminUser)->get("/dashboard/roles/{$adminRole->id}/edit")->assertStatus(200)->assertSee('Ubah Role');
        $this->actingAs($this->adminUser)->get('/dashboard/users/create')->assertStatus(200)->assertSee('userFormRoleSelector', false);
        $this->actingAs($this->adminUser)->get("/dashboard/users/{$this->adminUser->id}/edit")->assertStatus(200)->assertSee('userFormRoleSelector', false);

        // Endpoint lazy-load role options mendukung search & pagination
        $this->actingAs($this->adminUser)->getJson('/dashboard/roles/options?q=dok&per_page=2')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => [['id', 'name', 'display_name']], 'meta' => ['current_page', 'last_page', 'has_more', 'total']])
            ->assertJsonFragment(['name' => 'doctor']);

        // Non-berwenang (Manajer & Direktur) ditolak 403 di options & halaman create/edit
        $this->actingAs($this->manajerUser)->getJson('/dashboard/roles/options')->assertStatus(403);
        $this->actingAs($this->manajerUser)->get('/dashboard/roles/create')->assertStatus(403);
        $this->actingAs($this->manajerUser)->get('/dashboard/users/create')->assertStatus(403);
    }
}
