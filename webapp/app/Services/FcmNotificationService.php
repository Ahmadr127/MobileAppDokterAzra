<?php

namespace App\Services;

use App\Models\UserDeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmNotificationService
{
    public function sendToUser(int $userId, string $title, string $body, array $data = []): void
    {
        if (!config('services.firebase.enabled', true) || app()->runningUnitTests()) {
            return;
        }

        $tokens = UserDeviceToken::where('user_id', $userId)->pluck('fcm_token');
        if ($tokens->isEmpty()) {
            return;
        }

        $credentials = $this->loadCredentials();
        if (!$credentials) {
            return;
        }

        $accessToken = $this->getAccessToken($credentials);
        if (!$accessToken) {
            return;
        }

        $projectId = $credentials['project_id'];
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $stringData = [];
        foreach ($data as $key => $value) {
            $stringData[(string) $key] = is_scalar($value) ? (string) $value : json_encode($value);
        }

        foreach ($tokens as $token) {
            try {
                $payload = [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'android' => [
                            'priority' => 'HIGH',
                            'notification' => [
                                'channel_id' => 'dokter_azra_default',
                                'sound' => 'default',
                            ],
                        ],
                    ],
                ];

                if ($stringData !== []) {
                    $payload['message']['data'] = $stringData;
                }

                $response = Http::withToken($accessToken)
                    ->timeout(10)
                    ->post($endpoint, $payload);

                if ($response->failed()) {
                    $errorCode = $response->json('error.details.0.errorCode')
                        ?? $response->json('error.status');

                    if (in_array($errorCode, ['UNREGISTERED', 'NOT_FOUND'], true) || $response->status() === 404) {
                        UserDeviceToken::where('fcm_token', $token)->delete();
                    } else {
                        Log::warning('FCM send failed', [
                            'user_id' => $userId,
                            'status' => $response->status(),
                            'body' => $response->body(),
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('FCM send exception', [
                    'user_id' => $userId,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    private function loadCredentials(): ?array
    {
        $path = (string) config('services.firebase.credentials', '');
        if ($path === '') {
            return null;
        }

        $resolved = str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path)
            ? $path
            : base_path($path);

        if (!is_file($resolved)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($resolved), true);
        if (!is_array($decoded)
            || empty($decoded['project_id'])
            || empty($decoded['client_email'])
            || empty($decoded['private_key'])
            || empty($decoded['token_uri'])) {
            return null;
        }

        return $decoded;
    }

    private function getAccessToken(array $credentials): ?string
    {
        return Cache::remember('fcm_oauth_access_token_' . md5($credentials['client_email']), 3000, function () use ($credentials) {
            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $credentials['token_uri'],
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $signingInput = "{$header}.{$claims}";
            $signature = '';
            $signed = openssl_sign($signingInput, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
            if (!$signed) {
                Log::error('Failed to sign FCM JWT assertion.');
                return null;
            }

            $jwt = $signingInput . '.' . $this->base64UrlEncode($signature);

            $response = Http::asForm()
                ->timeout(10)
                ->post($credentials['token_uri'], [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if ($response->failed()) {
                Log::warning('Failed to obtain FCM OAuth2 token', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return null;
            }

            return $response->json('access_token');
        });
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
