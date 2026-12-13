<?php

namespace App\Libraries;

use Config\JobSathi;
use Firebase\JWT\JWT;
use Throwable;

/**
 * Firebase Cloud Messaging HTTP v1 client using service-account OAuth2 JWT assertion.
 */
class FcmClient implements FcmClientInterface
{
    private JobSathi $config;
    private ?string $cachedAccessToken = null;
    private int $tokenExpiresAt        = 0;

    public function __construct(?JobSathi $config = null)
    {
        $this->config = $config ?? config(JobSathi::class);
    }

    public function sendToToken(string $fcmToken, string $title, string $body, string $type = 'general', array $data = []): array
    {
        $projectId       = trim($this->config->fcmProjectId);
        $credentialsPath = trim($this->config->fcmCredentialsPath);

        if ($projectId === '' || $credentialsPath === '' || ! is_file($credentialsPath)) {
            return [
                'success'       => false,
                'invalid_token' => false,
                'error'         => 'FCM credentials not configured.',
            ];
        }

        try {
            $accessToken = $this->fetchOAuthAccessToken($credentialsPath);
        } catch (Throwable $e) {
            return [
                'success'       => false,
                'invalid_token' => false,
                'error'         => 'OAuth token error: ' . $e->getMessage(),
            ];
        }

        $stringData = ['type' => $type];
        foreach ($data as $k => $v) {
            $stringData[(string) $k] = is_scalar($v) ? (string) $v : (string) json_encode($v);
        }

        $payload = json_encode([
            'message' => [
                'token'        => $fcmToken,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                ],
                'data' => $stringData,
            ],
        ]);

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($response === false || $curlErr !== '') {
            return [
                'success'       => false,
                'invalid_token' => false,
                'error'         => $curlErr !== '' ? $curlErr : 'FCM network error',
            ];
        }

        if ($httpCode >= 200 && $httpCode < 300) {
            return ['success' => true, 'invalid_token' => false, 'error' => null];
        }

        $decoded      = json_decode((string) $response, true);
        $errMessage   = (string) ($decoded['error']['message'] ?? "HTTP {$httpCode}");
        $errStatus    = (string) ($decoded['error']['status'] ?? '');
        $invalidToken = $httpCode === 404 || in_array($errStatus, ['NOT_FOUND', 'UNREGISTERED'], true)
            || str_contains($errMessage, 'UNREGISTERED');

        return [
            'success'       => false,
            'invalid_token' => $invalidToken,
            'error'         => substr($errMessage, 0, 255),
        ];
    }

    private function fetchOAuthAccessToken(string $credentialsPath): string
    {
        if ($this->cachedAccessToken !== null && time() < ($this->tokenExpiresAt - 60)) {
            return $this->cachedAccessToken;
        }

        $raw  = (string) file_get_contents($credentialsPath);
        $json = json_decode($raw, true);
        if (! is_array($json) || empty($json['client_email']) || empty($json['private_key'])) {
            throw new \RuntimeException('Invalid Firebase service account JSON.');
        }

        $now = time();
        $jwt = JWT::encode([
            'iss'   => $json['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ], $json['private_key'], 'RS256');

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]),
        ]);

        $res      = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $tokenJson = json_decode((string) $res, true);
        if ($httpCode !== 200 || ! is_array($tokenJson) || empty($tokenJson['access_token'])) {
            throw new \RuntimeException('Unable to obtain Firebase OAuth token.');
        }

        $this->cachedAccessToken = (string) $tokenJson['access_token'];
        $this->tokenExpiresAt    = $now + (int) ($tokenJson['expires_in'] ?? 3600);

        return $this->cachedAccessToken;
    }
}
