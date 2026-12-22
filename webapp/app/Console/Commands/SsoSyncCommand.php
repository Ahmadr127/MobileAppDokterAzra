<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\SsoService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SsoSyncCommand extends Command
{
    public const CURSOR_CACHE_KEY = 'sso_sync_cursor';
    public const LAST_PUSH_CACHE_KEY = 'sso_sync_last_at';

    protected $signature = 'sso:sync
        {--limit=25 : Maksimum item push/pull per siklus (1-200)}
        {--full : Reset cursor dan tarik ulang seluruh snapshot dari SSO}';

    protected $description = 'Sinkronisasi user dua arah (reconcile) dengan Main SSO.';

    public function handle(SsoService $ssoService): int
    {
        if (!config('services.sso.sync_enabled')) {
            $this->info('sso:sync dilewati (SSO_SYNC_ENABLED=false).');

            return self::SUCCESS;
        }

        if (!$ssoService->isConfigured()) {
            $this->error('Konfigurasi SSO belum lengkap (SSO_BASE_URL, SSO_CLIENT_ID, SSO_CLIENT_SECRET).');

            return self::FAILURE;
        }

        if ($this->option('full')) {
            Cache::forget(self::CURSOR_CACHE_KEY);
            Cache::forget(self::LAST_PUSH_CACHE_KEY);
        }

        $limit = max(1, min(200, (int) $this->option('limit')));
        $cursor = Cache::get(self::CURSOR_CACHE_KEY);
        $cursor = is_string($cursor) && $cursor !== '' ? $cursor : null;
        $lastPushRaw = Cache::get(self::LAST_PUSH_CACHE_KEY);
        $lastPush = $lastPushRaw ? Carbon::parse($lastPushRaw) : null;

        $locals = User::withTrashed()
            ->when($lastPush, function ($q) use ($lastPush) {
                $q->where(function ($w) use ($lastPush) {
                    $w->where('updated_at', '>=', $lastPush)
                        ->orWhereNull('sso_id');
                });
            })
            ->orderBy('updated_at')
            ->limit($limit)
            ->get();

        // K1: Payload push TANPA role; password ikut dikirim sesuai arahan tim Main SSO
        $push = [];
        foreach ($locals as $user) {
            $push[] = [
                'sso_id' => $user->sso_id,
                'base_version' => $user->sso_id !== null ? $user->sso_sync_version : null, // K4
                'deleted' => $user->trashed(), // K11
                'data' => [
                    'name' => $user->name,
                    'nik' => $user->nik,
                    'username' => $user->username,
                    'email' => $user->email,
                    'password' => $user->password,
                    'organization_unit' => $user->organization_unit_code ?: null, // K10
                ],
            ];
        }

        $deferred = [];
        $failedAt = [];
        $conflicts = 0;
        $failed = 0;
        $pushSucceeded = 0;
        $pullApplied = 0;
        $pages = 0;
        $maxPages = 20;
        $startedAt = Carbon::now();

        try {
            do {
                $body = $ssoService->reconcile($cursor, $pages === 0 ? $push : [], $limit);

                if ($pages === 0) {
                    foreach (($body['results'] ?? []) as $result) {
                        $index = (int) ($result['index'] ?? -1);
                        $local = $locals->get($index);
                        if (!$local) {
                            continue;
                        }

                        $status = $result['status'] ?? null;
                        $code = $result['code'] ?? null;

                        if ($status === 'conflict') {
                            // K5: jangan ubah data lokal atau sso_sync_version saat konflik
                            $conflicts++;
                            if ($local->sso_id !== null) {
                                $deferred[(int) $local->sso_id] = true;
                            }
                            Log::warning('sso:sync conflict', [
                                'user_id' => $local->id,
                                'sso_id' => $local->sso_id,
                                'conflict_id' => $result['details']['conflict_id'] ?? null,
                                'fields' => $result['details']['conflicting_fields'] ?? [],
                            ]);
                            continue;
                        }

                        if ($status !== 'succeeded') {
                            $failed++;
                            $failedAt[] = $local->updated_at;

                            if ($code === 'identity_exists') {
                                $existingSsoId = isset($result['details']['existing_sso_id'])
                                    ? (int) $result['details']['existing_sso_id']
                                    : null;
                                if ($existingSsoId && !User::withTrashed()->where('sso_id', $existingSsoId)->where('id', '!=', $local->id)->exists()) {
                                    $local->update(['sso_id' => $existingSsoId]);
                                }
                            }

                            Log::warning('sso:sync item failed', [
                                'user_id' => $local->id,
                                'sso_id' => $local->sso_id,
                                'code' => $code,
                                'details' => $result['details'] ?? null,
                            ]);
                            continue;
                        }

                        $pushSucceeded++;
                        if (is_array($result['data'] ?? null)) {
                            $ssoService->upsertLocalUserFromSnapshot($result['data'], fromReconcile: false);
                        } elseif ($code === 'deleted' && !$local->trashed()) {
                            $local->delete();
                        }
                    }
                }

                // Pull snapshot dari SSO, lewati user yang konflik pada siklus ini (K5)
                foreach (($body['data'] ?? []) as $remote) {
                    $remoteSsoId = (int) ($remote['sso_id'] ?? 0);
                    if ($remoteSsoId > 0 && isset($deferred[$remoteSsoId])) {
                        continue;
                    }

                    $appliedResult = $ssoService->upsertLocalUserFromSnapshot($remote, fromReconcile: true);
                    if ($appliedResult['applied']) {
                        $pullApplied++;
                    }
                }

                $meta = $body['meta'] ?? [];
                $cursor = is_string($meta['next_cursor'] ?? null) ? $meta['next_cursor'] : null;
                $hasMore = (bool) ($meta['has_more'] ?? false);
                $pages++;
            } while ($hasMore && $cursor !== null && $pages < $maxPages);
        } catch (Throwable $e) {
            Log::error('sso:sync error', ['message' => $e->getMessage()]);
            $this->error("sso:sync gagal: {$e->getMessage()}");

            return self::FAILURE;
        }

        if ($cursor !== null) {
            Cache::put(self::CURSOR_CACHE_KEY, $cursor);
        }

        $nextLastPush = !empty($failedAt)
            ? collect($failedAt)->filter()->sort()->first()
            : $startedAt;

        if ($nextLastPush) {
            Cache::put(self::LAST_PUSH_CACHE_KEY, Carbon::parse($nextLastPush)->toIso8601String());
        }

        $summary = "sso:sync selesai — push_ok={$pushSucceeded}, pull_diterapkan={$pullApplied}, konflik={$conflicts}, gagal={$failed}.";
        Log::info($summary);
        $this->info($summary);

        return self::SUCCESS;
    }
}
