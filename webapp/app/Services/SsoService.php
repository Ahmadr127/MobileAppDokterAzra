<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class SsoService
{
    public const TOKEN_CACHE_KEY = 'sso_client_credentials_token';

    public function baseUrl(): string
    {
        return rtrim((string) config('services.sso.base_url', ''), '/');
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl() !== ''
            && filled(config('services.sso.client_id'))
            && filled(config('services.sso.client_secret'));
    }

    public function isBrowserSsoEnabled(): bool
    {
        return $this->isConfigured() && filled(config('services.sso.redirect_uri'));
    }

    public function buildAuthorizeUrl(string $state): string
    {
        $query = http_build_query([
            'client_id' => config('services.sso.client_id'),
            'redirect_uri' => config('services.sso.redirect_uri'),
            'response_type' => 'code',
            'scope' => '',
            'state' => $state,
        ]);

        return $this->baseUrl() . '/oauth/authorize?' . $query;
    }

    /**
     * Tukar OAuth2 authorization code menjadi access_token.
     *
     * @return array<string, mixed>
     */
    public function exchangeAuthorizationCode(string $code): array
    {
        $response = Http::asForm()
            ->acceptJson()
            ->timeout(15)
            ->post($this->baseUrl() . '/oauth/token', [
                'grant_type' => 'authorization_code',
                'client_id' => config('services.sso.client_id'),
                'client_secret' => config('services.sso.client_secret'),
                'redirect_uri' => config('services.sso.redirect_uri'),
                'code' => $code,
            ]);

        if (!$response->successful() || !filled($response->json('access_token'))) {
            Log::warning('SSO token exchange failed', [
                'status' => $response->status(),
            ]);
            throw new RuntimeException('Gagal menukar kode otorisasi dengan Server SSO.');
        }

        return (array) $response->json();
    }

    /**
     * Ambil access_token OAuth2 grant client_credentials (di-cache sampai mendekati expires_in).
     */
    public function getClientCredentialsToken(bool $forceRefresh = false): string
    {
        if ($forceRefresh) {
            Cache::forget(self::TOKEN_CACHE_KEY);
        }

        $cached = Cache::get(self::TOKEN_CACHE_KEY);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $response = Http::asForm()
            ->acceptJson()
            ->timeout(15)
            ->post($this->baseUrl() . '/oauth/token', [
                'grant_type' => 'client_credentials',
                'client_id' => config('services.sso.client_id'),
                'client_secret' => config('services.sso.client_secret'),
                'scope' => '',
            ]);

        if (!$response->successful() || !filled($response->json('access_token'))) {
            Log::warning('SSO client_credentials token request failed', [
                'status' => $response->status(),
            ]);
            throw new RuntimeException('Gagal mendapatkan token sinkronisasi dari Server SSO.');
        }

        $token = (string) $response->json('access_token');
        $expiresIn = (int) ($response->json('expires_in') ?? 3600);
        $ttlSeconds = max(60, min(3300, $expiresIn - 300));

        Cache::put(self::TOKEN_CACHE_KEY, $token, now()->addSeconds($ttlSeconds));

        return $token;
    }

    /**
     * Ambil profil user SSO dari endpoint /api/user menggunakan Bearer token user.
     *
     * @return array<string, mixed>
     */
    public function fetchSsoUser(string $accessToken): array
    {
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(15)
            ->get($this->baseUrl() . '/api/user');

        if (!$response->successful()) {
            Log::warning('SSO /api/user fetch failed', [
                'status' => $response->status(),
            ]);
            throw new RuntimeException('Token SSO tidak valid atau kedaluwarsa.');
        }

        $payload = $response->json('data') ?? $response->json();

        if (!is_array($payload) || (empty($payload['id']) && empty($payload['sso_id']))) {
            throw new RuntimeException('Data profil dari Server SSO tidak lengkap.');
        }

        return $payload;
    }

    /**
     * Panggil endpoint sinkronisasi 2 arah POST /api/sync/reconcile.
     *
     * @param  array<int, array<string, mixed>>  $push
     * @return array<string, mixed>
     */
    public function reconcile(?string $cursor, array $push, int $limit = 100): array
    {
        $token = $this->getClientCredentialsToken();

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(90)
            ->post($this->baseUrl() . '/api/sync/reconcile', [
                'cursor' => $cursor,
                'limit' => max(1, min(500, $limit)),
                'push' => $push,
            ]);

        if ($response->status() === 401) {
            $token = $this->getClientCredentialsToken(forceRefresh: true);
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(90)
                ->post($this->baseUrl() . '/api/sync/reconcile', [
                    'cursor' => $cursor,
                    'limit' => max(1, min(500, $limit)),
                    'push' => $push,
                ]);
        }

        if (!$response->successful()) {
            Log::warning('SSO reconcile request failed', [
                'status' => $response->status(),
                'code' => $response->json('code'),
            ]);
            throw new RuntimeException("Permintaan reconcile SSO gagal (HTTP {$response->status()}).");
        }

        return (array) $response->json();
    }

    /**
     * Terapkan snapshot user dari SSO (baik dari /api/user maupun /api/sync/reconcile).
     * Mematuhi ketetapan K1 (tanpa role), K2 (password hanya SSO -> Client),
     * K9 (idempotent berbasis sso_id + sync_version), K10 (unit opsional), dan K11 (withTrashed).
     *
     * @param  array<string, mixed>  $snapshot
     * @return array{user: User, applied: bool, created: bool}
     */
    public function upsertLocalUserFromSnapshot(array $snapshot, bool $fromReconcile = false): array
    {
        $ssoId = isset($snapshot['sso_id'])
            ? (int) $snapshot['sso_id']
            : (isset($snapshot['id']) ? (int) $snapshot['id'] : null);

        $remoteVersion = isset($snapshot['sync_version']) ? (int) $snapshot['sync_version'] : null;
        $remoteDeleted = !empty($snapshot['deleted_at']);

        $nik = $this->cleanNullableString($snapshot['nik'] ?? null);
        $email = $this->cleanNullableString($snapshot['email'] ?? null);
        $username = $this->cleanNullableString($snapshot['username'] ?? null);
        $name = $this->cleanNullableString($snapshot['name'] ?? null);

        // K11: selalu cocokkan dengan withTrashed(): sso_id -> nik -> email -> username
        $localUser = $this->findLocalUser($ssoId, $nik, $email, $username);

        // K9: abaikan snapshot lama/sama pada mode reconcile
        if ($fromReconcile && $localUser && $remoteVersion !== null && $localUser->sso_sync_version !== null) {
            $sameDeletedState = $localUser->trashed() === $remoteDeleted;
            if ($localUser->sso_id === $ssoId && $localUser->sso_sync_version >= $remoteVersion && $sameDeletedState) {
                return ['user' => $localUser, 'applied' => false, 'created' => false];
            }
        }

        // K10: organization_unit opsional, ambil code jika ada
        $unitCode = null;
        if (isset($snapshot['organization_unit'])) {
            if (is_array($snapshot['organization_unit'])) {
                $unitCode = $this->cleanNullableString($snapshot['organization_unit']['code'] ?? null);
            } elseif (is_string($snapshot['organization_unit'])) {
                $unitCode = $this->cleanNullableString($snapshot['organization_unit']);
            }
        }

        $safeEmail = $email
            ?: ($localUser?->email ?? (($nik ? Str::slug($nik) : "sso-{$ssoId}") . '@sso.local'));
        $safeUsername = $username
            ?: ($localUser?->username ?? ($nik ?: "sso_{$ssoId}"));
        $safeName = $name ?: ($localUser?->name ?? $safeUsername);

        // Tangani bentrok username/email dengan user SSO lain yang berbeda
        $safeUsername = $this->resolveUniqueUsername($safeUsername, $localUser, $ssoId);
        $safeEmail = $this->resolveUniqueEmail($safeEmail, $localUser, $ssoId);

        $attributes = [
            'sso_id' => $ssoId ?? $localUser?->sso_id,
            'sso_sync_version' => $remoteVersion ?? $localUser?->sso_sync_version,
            'sso_synced_at' => Carbon::now(),
            'name' => mb_substr($safeName, 0, 150),
            'nik' => $nik !== null ? mb_substr($nik, 0, 32) : ($localUser?->nik),
            'username' => mb_substr($safeUsername, 0, 50),
            'email' => mb_substr($safeEmail, 0, 150),
        ];

        if ($unitCode !== null) {
            $attributes['organization_unit_code'] = mb_substr($unitCode, 0, 50);
        }

        // K2: password hash bcrypt dari SSO adalah source of truth; JANGAN pernah di-log
        if (is_string($snapshot['password'] ?? null) && $snapshot['password'] !== '') {
            $attributes['password'] = $snapshot['password'];
        }

        $created = false;

        if ($localUser) {
            if ($localUser->trashed() && !$remoteDeleted) {
                $localUser->restore();
            }

            $localUser->fill($attributes);
            $localUser->save();

            if ($remoteDeleted && !$localUser->trashed()) {
                $localUser->delete();
            }
        } else {
            $attributes['password'] = $attributes['password'] ?? bcrypt(Str::random(32));
            $localUser = User::create($attributes);
            $created = true;

            // K1: role TIDAK diambil dari SSO. Hanya beri default role lokal jika dikonfigurasi.
            $defaultRoleName = $this->cleanNullableString(config('services.sso.default_role'));
            if ($defaultRoleName !== null) {
                $defaultRole = Role::where('name', $defaultRoleName)->first();
                if ($defaultRole) {
                    $localUser->roles()->syncWithoutDetaching([$defaultRole->id]);
                    $localUser->flushRbacCache();
                }
            }

            if ($remoteDeleted) {
                $localUser->delete();
            }
        }

        return ['user' => $localUser->fresh(['roles', 'doctor']) ?? $localUser, 'applied' => true, 'created' => $created];
    }

    private function findLocalUser(?int $ssoId, ?string $nik, ?string $email, ?string $username): ?User
    {
        if ($ssoId !== null) {
            $found = User::withTrashed()->where('sso_id', $ssoId)->first();
            if ($found) {
                return $found;
            }
        }

        if ($nik !== null) {
            $found = User::withTrashed()->where('nik', $nik)->first();
            if ($found) {
                return $found;
            }
        }

        if ($email !== null) {
            $found = User::withTrashed()->where('email', $email)->first();
            if ($found) {
                return $found;
            }
        }

        if ($username !== null) {
            $found = User::withTrashed()->where('username', $username)->first();
            if ($found) {
                return $found;
            }
        }

        return null;
    }

    private function resolveUniqueUsername(string $username, ?User $currentUser, ?int $ssoId): string
    {
        $conflict = User::withTrashed()
            ->where('username', $username)
            ->when($currentUser, fn ($q) => $q->where('id', '!=', $currentUser->id))
            ->first();

        if (!$conflict) {
            return $username;
        }

        $suffix = $ssoId !== null ? "_sso_{$ssoId}" : '_' . Str::lower(Str::random(4));
        $base = mb_substr($username, 0, max(1, 50 - mb_strlen($suffix)));

        return $base . $suffix;
    }

    private function resolveUniqueEmail(string $email, ?User $currentUser, ?int $ssoId): string
    {
        $conflict = User::withTrashed()
            ->where('email', $email)
            ->when($currentUser, fn ($q) => $q->where('id', '!=', $currentUser->id))
            ->first();

        if (!$conflict) {
            return $email;
        }

        $localPart = Str::before($email, '@') ?: 'user';
        $domain = Str::after($email, '@') ?: 'sso.local';
        $suffix = $ssoId !== null ? "+sso{$ssoId}" : '+' . Str::lower(Str::random(4));

        return mb_substr($localPart, 0, 80) . $suffix . '@' . $domain;
    }

    private function cleanNullableString(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
