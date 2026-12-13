<?php

namespace App\Libraries;

use Config\JobSathi;
use Razorpay\Api\Api;
use RuntimeException;
use Throwable;

/**
 * Concrete Razorpay SDK gateway implementation.
 */
class RazorpayGateway implements RazorpayGatewayInterface
{
    private JobSathi $config;

    public function __construct(?JobSathi $config = null)
    {
        $this->config = $config ?? config(JobSathi::class);
    }

    public function createOrder(int $amountPaise, string $currency, string $receipt, array $notes = []): array
    {
        $keyId     = trim($this->config->razorpayKeyId);
        $keySecret = trim($this->config->razorpayKeySecret);

        if ($keyId === '' || $keySecret === '') {
            throw new RuntimeException('Razorpay API credentials are not configured.');
        }

        try {
            $api   = new Api($keyId, $keySecret);
            $order = $api->order->create([
                'receipt'  => $receipt,
                'amount'   => $amountPaise,
                'currency' => $currency,
                'notes'    => $notes,
            ]);

            return $order->toArray();
        } catch (Throwable $e) {
            log_message('error', 'Razorpay createOrder failed: {msg}', ['msg' => $e->getMessage()]);
            throw new ApiException('Unable to initiate payment order with Razorpay.', 502);
        }
    }

    public function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $keySecret = trim($this->config->razorpayKeySecret);
        if ($keySecret === '' || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $keySecret);

        return hash_equals($expected, $signature);
    }

    public function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool
    {
        $webhookSecret = trim($this->config->razorpayWebhookSecret);
        if ($webhookSecret === '' || $signatureHeader === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $webhookSecret);

        return hash_equals($expected, $signatureHeader);
    }

    public function getKeyId(): string
    {
        return $this->config->razorpayKeyId;
    }
}
