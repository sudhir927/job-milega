<?php

namespace App\Libraries;

/**
 * Abstraction over Razorpay API for clean testability.
 */
interface RazorpayGatewayInterface
{
    /**
     * Create a Razorpay order and return its attributes (including 'id').
     *
     * @param array<string, mixed> $notes
     * @return array<string, mixed>
     */
    public function createOrder(int $amountPaise, string $currency, string $receipt, array $notes = []): array;

    public function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool;

    public function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool;

    public function getKeyId(): string;
}
