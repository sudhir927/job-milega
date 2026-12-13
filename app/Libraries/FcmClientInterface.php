<?php

namespace App\Libraries;

/**
 * Abstraction for Firebase Cloud Messaging push delivery.
 */
interface FcmClientInterface
{
    /**
     * Send a push notification to a single FCM device token.
     *
     * @param array<string, mixed> $data
     * @return array{success: bool, invalid_token: bool, error: ?string}
     */
    public function sendToToken(string $fcmToken, string $title, string $body, string $type = 'general', array $data = []): array;
}
