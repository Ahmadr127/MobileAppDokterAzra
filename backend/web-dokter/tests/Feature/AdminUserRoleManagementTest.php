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
            $this->actingAs($nonAdmin)->get('/dasbor/roles')->assertStatus(403);
            $this->actingAs($nonAdmin)->post('/dasbor/roles', [])->assertStatus(403);
            $this->actingAs($nonAdmin)->get('/dasbor/users')->assertStatus(403);
            $this->actingAs($nonAdmin)->post('/dasbor/users', [])->assertStatus(403);
        }
    }

    public function test_admin_can_create_custom_role_assign_to_user_and_enforce_permissions(): void
    {
        $dashboardPerm = Permission::where('name', PermissionName::DashboardAccess->value)->firstOrFail();
        $jasmedPerm = Permission::where('name', PermissionName::JasmedManage->value)->firstOrFail();

        // 1. Admin buat role custom "keuangan" dengan 2 permission
        $this->actingAs($this->adminUser)->post('/dasbor/roles', [
            'name' => 'keuangan_unit',
            'display_name' => 'Staf Keuangan Unit',
            'description' => 'Khusus kelola jasmed',
            'permissions' => [$dashboardPerm->id, $jasmedPerm->id],
        ])->assertRedirect();

        $customRole = Role::where('name', 'keuangan_unit')->firstOrFail();
        $this->assertCount(2, $customRole->permissions);

        // 2. Admin buat user baru dengan role custom tersebut
        $this->actingAs($this->adminUser)->post('/dasbor/users', [
            'name' => 'Staf Keuangan Baru',
            'username' => 'keuangan_baru',
            'email' => 'keuangan_baru@rsazra.co.id',
            'password' => 'password123',
            'roles' => [$customRole->id],
        ])->assertRedirect();

        $newUser = User::where('username', 'keuangan_baru')->firstOrFail();

        // 3. User baru bisa akses /dasbor/jasmed, tetapi ditolak 403 di /dasbor/roles & /dasbor/cuti
        $this->actingAs($newUser)->get('/dasbor/jasmed')->assertStatus(200);
        $this->actingAs($newUser)->get('/dasbor/roles')->assertStatus(403);
        $this->actingAs($newUser)->get('/dasbor/cuti')->assertStatus(403);

        // 4. Role custom yang masih dipakai user tidak bisa dihapus
        $this->actingAs($this->adminUser)->delete("/dasbor/roles/{$customRole->id}")->assertSessionHasErrors('role');

        // 5. Setelah user dihapus, role custom bisa dihapus
        $this->actingAs($this->adminUser)->delete("/dasbor/users/{$newUser->id}")->assertRedirect();
        $this->actingAs($this->adminUser)->delete("/dasbor/roles/{$customRole->id}")->assertRedirect();
        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }

    public function test_admin_creating_doctor_user_automatically_creates_doctor_profile(): void
    {
        $doctorRole = Role::where('name', UserRole::Doctor->value)->firstOrFail();

        $this->actingAs($this->adminUser)->post('/dasbor/users', [
            'name' => 'dr. Maya Sari, Sp.OG',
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
        $this->actingAs($this->adminUser)->delete("/dasbor/roles/{$adminRole->id}")->assertSessionHasErrors('role');
        $this->actingAs($this->adminUser)->delete("/dasbor/roles/{$manajerRole->id}")->assertSessionHasErrors('role');

        // Update role admin dengan permissions kosong tetap mempertahankan permission inti RBAC
        $this->actingAs($this->adminUser)->patch("/dasbor/roles/{$adminRole->id}", [
            'display_name' => 'Admin Operasional',
            'description' => 'Updated',
            'permissions' => [],
        ])->assertRedirect();

        $adminRole->refresh();
        $permNames = $adminRole->permissions()->pluck('name')->all();
        $this->assertContains(PermissionName::DashboardAccess->value, $permNames);
        $this->assertContains(PermissionName::UsersManage->value, $permNames);
        $this->assertContains(PermissionName::RolesManage->value, $permNames);

        // Admin tidak boleh menghapus akun dirinya sendiri atau mencabut role admin dari dirinya sendiri
        $this->actingAs($this->adminUser)->delete("/dasbor/users/{$this->adminUser->id}")->assertSessionHasErrors('user');
        $this->actingAs($this->adminUser)->patch("/dasbor/users/{$this->adminUser->id}", [
            'name' => $this->adminUser->name,
            'username' => $this->adminUser->username,
            'email' => $this->adminUser->email,
            'roles' => [$manajerRole->id],
        ])->assertSessionHasErrors('roles');
    }
}
