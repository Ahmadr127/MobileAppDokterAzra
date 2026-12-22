<?php

namespace Tests\Feature;

use App\Console\Commands\SsoSyncCommand;
use App\Enums\UserRole;
use App\Models\Doctor;
use App\Models\Role;
use App\Models\User;
use App\Services\SsoService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SsoIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        config([
            'services.sso.base_url' => 'https://mainsso.test',
            'services.sso.client_id' => 'dokterazra-client-id',
            'services.sso.client_secret' => 'dokterazra-client-secret',
            'services.sso.redirect_uri' => 'http://127.0.0.1:8000/auth/sso-callback',
            'services.sso.sync_enabled' => true,
            'services.sso.default_role' => null,
        ]);

        Cache::forget(SsoService::TOKEN_CACHE_KEY);
        Cache::forget(SsoSyncCommand::CURSOR_CACHE_KEY);
        Cache::forget(SsoSyncCommand::LAST_PUSH_CACHE_KEY);
    }

    public function test_browser_sso_redirect_and_callback_preserves_local_role_and_syncs_password(): void
    {
        $ssoPasswordHash = Hash::make('rahasia-sso-baru');

        $existingUser = User::create([
            'name' => 'Admin Lokal Lama',
            'username' => 'admin.sso',
            'email' => 'admin.sso@rsazra.co.id',
            'password' => Hash::make('password-lama'),
        ]);
        $existingUser->assignRole(UserRole::Admin);

        Http::fake([
            'https://mainsso.test/oauth/token' => Http::response([
                'access_token' => 'sso-user-access-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
            ], 200),
            'https://mainsso.test/api/user' => Http::response([
                'data' => [
                    'id' => 901,
                    'name' => 'Admin Dari SSO',
                    'nik' => '3201010101019001',
                    'username' => 'admin.sso',
                    'email' => 'admin.sso@rsazra.co.id',
                    'password' => $ssoPasswordHash,
                    'role' => 'staff', // K1: wajib diabaikan
                    'organization_unit' => ['id' => 3, 'code' => 'IT', 'name' => 'IT', 'type' => 'department'],
                    'sync_version' => 5,
                    'deleted_at' => null,
                ],
            ], 200),
        ]);

        // 1. Redirect menyimpan state di session
        $redirect = $this->get('/auth/sso/redirect');
        $redirect->assertRedirect();
        $location = (string) $redirect->headers->get('Location');
        $this->assertStringStartsWith('https://mainsso.test/oauth/authorize?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $state = $query['state'] ?? '';
        $this->assertNotEmpty($state);

        // 2. State salah -> 419
        $this->withSession(['sso_state' => 'expected-state'])
            ->get('/auth/sso-callback?code=abc&state=wrong-state')
            ->assertStatus(419);

        // 3. Callback valid -> login lokal, role Admin TIDAK tertimpa role SSO (staff), password hash tersinkron
        $this->withSession(['sso_state' => $state])
            ->get("/auth/sso-callback?code=valid-code&state={$state}")
            ->assertRedirect(route('dashboard.home'));

        $existingUser->refresh();
        $this->assertAuthenticatedAs($existingUser);
        $this->assertEquals(901, $existingUser->sso_id);
        $this->assertEquals(5, $existingUser->sso_sync_version);
        $this->assertEquals('Admin Dari SSO', $existingUser->name);
        $this->assertEquals('3201010101019001', $existingUser->nik);
        $this->assertEquals('IT', $existingUser->organization_unit_code);
        $this->assertTrue($existingUser->hasRole(UserRole::Admin));
        $this->assertTrue(Hash::check('rahasia-sso-baru', $existingUser->password));
    }

    public function test_browser_and_api_sso_login_reject_user_without_local_role(): void
    {
        Http::fake([
            'https://mainsso.test/oauth/token' => Http::response(['access_token' => 'tok-new'], 200),
            'https://mainsso.test/api/user' => Http::response([
                'data' => [
                    'id' => 902,
                    'name' => 'Karyawan Non Dokter',
                    'nik' => '3201010101019002',
                    'username' => 'karyawan.umum',
                    'email' => 'karyawan.umum@rsazra.co.id',
                    'password' => Hash::make('pass123'),
                    'sync_version' => 1,
                    'deleted_at' => null,
                ],
            ], 200),
        ]);

        // Browser SSO: tersimpan di users lokal tanpa role, namun ditolak masuk portal/dashboard
        $this->withSession(['sso_state' => 'state-ok'])
            ->get('/auth/sso/callback?code=abc&state=state-ok')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
        $this->assertDatabaseHas('users', ['sso_id' => 902, 'username' => 'karyawan.umum']);

        // API SSO (v1 & alias): balas 403
        $this->postJson('/api/v1/auth/sso-login', ['access_token' => 'tok-new'])
            ->assertStatus(403);
        $this->postJson('/api/sso-login', ['access_token' => 'tok-new'])
            ->assertStatus(403);
    }

    public function test_api_sso_login_issues_sanctum_token_and_rejects_invalid_token(): void
    {
        $user = User::create([
            'name' => 'dr. API SSO',
            'username' => 'dr.apisso',
            'email' => 'dr.apisso@rsazra.co.id',
            'password' => Hash::make('old'),
        ]);
        $user->assignRole(UserRole::Doctor);
        Doctor::create([
            'user_id' => $user->id,
            'doctor_code' => 'DR-SSO-01',
            'full_name' => 'dr. API SSO',
            'specialty' => 'Penyakit Dalam',
            'ksm_name' => 'KSM Penyakit Dalam',
            'annual_leave_quota' => 12,
            'is_active' => true,
        ]);

        Http::fake([
            'https://mainsso.test/api/user' => function (HttpClientRequest $req) {
                if ($req->header('Authorization')[0] === 'Bearer good-token') {
                    return Http::response([
                        'data' => [
                            'id' => 903,
                            'name' => 'dr. API SSO',
                            'nik' => '3201010101019003',
                            'username' => 'dr.apisso',
                            'email' => 'dr.apisso@rsazra.co.id',
                            'sync_version' => 2,
                            'deleted_at' => null,
                        ],
                    ], 200);
                }

                return Http::response(['message' => 'Unauthenticated'], 401);
            },
        ]);

        $this->postJson('/api/v1/auth/sso-login', ['access_token' => 'bad-token'])
            ->assertStatus(401);

        $this->postJson('/api/v1/auth/sso-login', ['access_token' => 'good-token'])
            ->assertStatus(200)
            ->assertJsonStructure(['status', 'token', 'user', 'data' => ['user', 'access_token', 'token_type']])
            ->assertJsonPath('user.sso_id', 903);
    }

    public function test_sso_sync_command_respects_k1_k2_k4_k5_k9_k11(): void
    {
        // User 1: belum tertaut -> first link (K4)
        $localFirstLink = User::create([
            'name' => 'Nama Lokal Sementara',
            'username' => 'dr.link',
            'email' => 'dr.link@rsazra.co.id',
            'password' => Hash::make('lokal'),
        ]);
        $localFirstLink->assignRole(UserRole::Doctor);

        // User 2: sudah tertaut -> akan berstatus conflict (K5)
        $localConflict = User::create([
            'sso_id' => 702,
            'sso_sync_version' => 2,
            'name' => 'Perubahan Lokal Konflik',
            'username' => 'dr.conflict',
            'email' => 'dr.conflict@rsazra.co.id',
            'password' => Hash::make('lokal'),
        ]);
        $localConflict->assignRole(UserRole::Manajer);

        // User 3: sudah di versi 5 -> snapshot versi 4 wajib diabaikan (K9)
        $localNewer = User::create([
            'sso_id' => 703,
            'sso_sync_version' => 5,
            'name' => 'Nama Versi Lima',
            'username' => 'dr.newer',
            'email' => 'dr.newer@rsazra.co.id',
            'password' => Hash::make('lokal'),
        ]);
        $localNewer->assignRole(UserRole::Doctor);

        $capturedPush = [];

        Http::fake([
            'https://mainsso.test/oauth/token' => Http::response([
                'access_token' => 'sync-bearer-token',
                'token_type' => 'Bearer',
                'expires_in' => 86400,
            ], 200),
            'https://mainsso.test/api/sync/reconcile' => function (HttpClientRequest $req) use (&$capturedPush) {
                $capturedPush = $req->data()['push'] ?? [];

                $findIdx = function (string $username) use ($capturedPush): int {
                    foreach ($capturedPush as $idx => $item) {
                        if (($item['data']['username'] ?? null) === $username) {
                            return $idx;
                        }
                    }

                    return -1;
                };

                $idxLink = $findIdx('dr.link');
                $idxConflict = $findIdx('dr.conflict');
                $idxNewer = $findIdx('dr.newer');

                return Http::response([
                    'results' => [
                        [
                            'index' => $idxLink,
                            'operation' => 'link',
                            'status' => 'succeeded',
                            'code' => 'linked',
                            'data' => [
                                'sso_id' => 701,
                                'name' => 'Nama Resmi SSO',
                                'nik' => '3201010101010701',
                                'username' => 'dr.link',
                                'email' => 'dr.link@rsazra.co.id',
                                'password' => Hash::make('sso-linked-pass'),
                                'sync_version' => 3,
                                'deleted_at' => null,
                            ],
                        ],
                        [
                            'index' => $idxConflict,
                            'operation' => 'update',
                            'status' => 'conflict',
                            'code' => 'conflict',
                            'details' => [
                                'conflict_id' => 99,
                                'server_version' => 3,
                                'conflicting_fields' => ['name'],
                            ],
                        ],
                        [
                            'index' => $idxNewer,
                            'operation' => 'update',
                            'status' => 'succeeded',
                            'code' => 'unchanged',
                            'data' => [
                                'sso_id' => 703,
                                'name' => 'Nama Versi Lima',
                                'username' => 'dr.newer',
                                'email' => 'dr.newer@rsazra.co.id',
                                'sync_version' => 5,
                                'deleted_at' => null,
                            ],
                        ],
                    ],
                    'data' => [
                        // Konflik di siklus ini -> wajib di-skip (K5)
                        [
                            'sso_id' => 702,
                            'name' => 'Nama Dari SSO Saat Konflik',
                            'username' => 'dr.conflict',
                            'email' => 'dr.conflict@rsazra.co.id',
                            'sync_version' => 4,
                            'deleted_at' => null,
                        ],
                        // Versi lebih lama (4 < 5) -> wajib diabaikan (K9)
                        [
                            'sso_id' => 703,
                            'name' => 'Nama Versi Empat Basi',
                            'username' => 'dr.newer',
                            'email' => 'dr.newer@rsazra.co.id',
                            'sync_version' => 4,
                            'deleted_at' => null,
                        ],
                        // User baru ter-soft-delete di SSO -> tombstone (K11)
                        [
                            'sso_id' => 704,
                            'name' => 'User Tombstone',
                            'username' => 'user.tombstone',
                            'email' => 'tombstone@rsazra.co.id',
                            'sync_version' => 2,
                            'deleted_at' => now()->toIso8601String(),
                        ],
                    ],
                    'meta' => [
                        'next_cursor' => 'cursor-next-1',
                        'has_more' => false,
                    ],
                ], 200);
            },
        ]);

        $this->artisan('sso:sync', ['--limit' => 200])->assertExitCode(0);

        // K1: pastikan tidak ada field role di payload push; password ikut dikirim
        $this->assertNotEmpty($capturedPush);
        foreach ($capturedPush as $item) {
            $this->assertArrayNotHasKey('role', $item['data']);
            $this->assertArrayHasKey('password', $item['data']);
        }

        // K4: first link menerapkan snapshot SSO & menjaga role lokal
        $localFirstLink->refresh();
        $this->assertEquals(701, $localFirstLink->sso_id);
        $this->assertEquals(3, $localFirstLink->sso_sync_version);
        $this->assertEquals('Nama Resmi SSO', $localFirstLink->name);
        $this->assertTrue($localFirstLink->hasRole(UserRole::Doctor));
        $this->assertTrue(Hash::check('sso-linked-pass', $localFirstLink->password));

        // K5: konflik TIDAK mengubah data maupun sso_sync_version
        $localConflict->refresh();
        $this->assertEquals(2, $localConflict->sso_sync_version);
        $this->assertEquals('Perubahan Lokal Konflik', $localConflict->name);

        // K9: versi lebih lama diabaikan
        $localNewer->refresh();
        $this->assertEquals('Nama Versi Lima', $localNewer->name);
        $this->assertEquals(5, $localNewer->sso_sync_version);

        // K11: tombstone tersimpan sebagai soft delete
        $this->assertSoftDeleted('users', ['sso_id' => 704, 'username' => 'user.tombstone']);
        $this->assertEquals('cursor-next-1', Cache::get(SsoSyncCommand::CURSOR_CACHE_KEY));
    }

    public function test_grant_admin_command_and_soft_delete_restore_on_user_store(): void
    {
        $admin = User::create([
            'name' => 'Admin Test',
            'username' => 'admin.test.sso',
            'email' => 'admin.test.sso@rsazra.co.id',
            'password' => Hash::make('password123'),
        ]);
        $this->artisan('sso:grant-admin', ['username' => 'admin.test.sso'])->assertExitCode(0);
        $this->assertTrue($admin->fresh()->hasRole(UserRole::Admin));

        // Buat user lalu soft-delete -> buat ulang via UserManagementController::store() harus restore id lama
        $trashed = User::create([
            'sso_id' => 888,
            'name' => 'User Lama',
            'username' => 'user.restore',
            'email' => 'user.restore@rsazra.co.id',
            'password' => Hash::make('oldpass'),
        ]);
        $oldId = $trashed->id;
        $trashed->delete();

        $manajerRole = Role::where('name', UserRole::Manajer->value)->firstOrFail();

        $this->actingAs($admin)->post('/dashboard/users', [
            'name' => 'User Lama Dipulihkan',
            'nik' => '3201010101010888',
            'username' => 'user.restore',
            'email' => 'user.restore@rsazra.co.id',
            'password' => 'newpass123',
            'roles' => [$manajerRole->id],
        ])->assertRedirect(route('dashboard.users.index'));

        $restored = User::findOrFail($oldId);
        $this->assertFalse($restored->trashed());
        $this->assertEquals(888, $restored->sso_id);
        $this->assertEquals('User Lama Dipulihkan', $restored->name);
        $this->assertTrue($restored->hasRole(UserRole::Manajer));
    }
}
