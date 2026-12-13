<?php

namespace App\Services;

use App\Libraries\ApiException;
use App\Libraries\RazorpayGatewayInterface;
use App\Models\PaymentModel;
use App\Models\PlanModel;
use App\Models\SubscriptionModel;
use Config\Database;
use Config\Services;

/**
 * Handles subscription plans, Razorpay order creation, payment verification, and idempotent webhooks.
 */
class PaymentService
{
    private PlanModel $planModel;
    private PaymentModel $paymentModel;
    private SubscriptionModel $subscriptionModel;
    private SubscriptionService $subscriptionService;
    private RazorpayGatewayInterface $gateway;

    public function __construct(
        ?PlanModel $planModel = null,
        ?PaymentModel $paymentModel = null,
        ?SubscriptionModel $subscriptionModel = null,
        ?SubscriptionService $subscriptionService = null,
        ?RazorpayGatewayInterface $gateway = null
    ) {
        $this->planModel           = $planModel ?? model(PlanModel::class);
        $this->paymentModel        = $paymentModel ?? model(PaymentModel::class);
        $this->subscriptionModel   = $subscriptionModel ?? model(SubscriptionModel::class);
        $this->subscriptionService = $subscriptionService ?? new SubscriptionService();
        $this->gateway             = $gateway ?? Services::razorpayGateway();
    }

    /**
     * List active subscription plans, optionally filtered by role.
     *
     * @return list<array<string, mixed>>
     */
    public function listPlans(?string $forRole = null): array
    {
        $builder = $this->planModel->where('is_active', 1);
        if ($forRole !== null && $forRole !== '') {
            $builder->where('for_role', $forRole);
        }

        $rows = $builder->orderBy('price', 'ASC')->orderBy('id', 'ASC')->findAll();

        return array_map(static function (array $plan): array {
            return [
                'id'                   => (int) $plan['id'],
                'name'                 => $plan['name'],
                'for_role'             => $plan['for_role'],
                'price'                => (float) $plan['price'],
                'duration_days'        => (int) $plan['duration_days'],
                'job_posts_limit'      => (int) $plan['job_posts_limit'],
                'contact_unlock_limit' => (int) $plan['contact_unlock_limit'],
                'featured_limit'       => (int) $plan['featured_limit'],
            ];
        }, $rows);
    }

    /**
     * Create a Razorpay order using the server-side plan price only.
     *
     * @return array<string, mixed>
     */
    public function createOrder(int $userId, int $planId): array
    {
        $plan = $this->planModel->where('id', $planId)->where('is_active', 1)->first();
        if (! is_array($plan)) {
            throw new ApiException('Selected plan not found or inactive.', 404);
        }

        $priceInr = round((float) $plan['price'], 2);
        if ($priceInr <= 0.0) {
            throw new ApiException('Free plan does not require payment.', 422);
        }

        $amountPaise = (int) round($priceInr * 100);
        $receipt     = 'js_' . $userId . '_' . $planId . '_' . time();

        $order = $this->gateway->createOrder($amountPaise, 'INR', $receipt, [
            'user_id' => (string) $userId,
            'plan_id' => (string) $planId,
        ]);

        $orderId = (string) ($order['id'] ?? '');
        if ($orderId === '') {
            throw new ApiException('Invalid order response from Razorpay.', 502);
        }

        $paymentId = (int) $this->paymentModel->insert([
            'user_id'           => $userId,
            'plan_id'           => $planId,
            'razorpay_order_id' => $orderId,
            'amount'            => number_format($priceInr, 2, '.', ''),
            'status'            => 'created',
            'raw_response'      => json_encode($order, JSON_UNESCAPED_UNICODE),
        ], true);

        return [
            'payment_id'        => $paymentId,
            'razorpay_order_id' => $orderId,
            'amount'            => $priceInr,
            'amount_paise'      => $amountPaise,
            'currency'          => 'INR',
            'key_id'            => $this->gateway->getKeyId(),
            'plan'              => [
                'id'            => (int) $plan['id'],
                'name'          => $plan['name'],
                'duration_days' => (int) $plan['duration_days'],
            ],
        ];
    }

    /**
     * Verify Razorpay checkout signature and activate subscription idempotently.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function verifyPayment(int $userId, array $input): array
    {
        $orderId   = trim((string) $input['razorpay_order_id']);
        $paymentId = trim((string) $input['razorpay_payment_id']);
        $signature = trim((string) $input['razorpay_signature']);

        $payment = $this->paymentModel->where('razorpay_order_id', $orderId)->first();
        if (! is_array($payment)) {
            throw new ApiException('Payment order not found.', 404);
        }

        if ((int) $payment['user_id'] !== $userId) {
            throw new ApiException('Forbidden: payment order belongs to another user.', 403);
        }

        if (! $this->gateway->verifyPaymentSignature($orderId, $paymentId, $signature)) {
            if ($payment['status'] === 'created') {
                $this->paymentModel->update($payment['id'], ['status' => 'failed']);
            }
            throw new ApiException('Invalid Razorpay payment signature.', 400);
        }

        $subscription = $this->activateSubscriptionForPayment($payment, $paymentId, [
            'source'              => 'verify_endpoint',
            'razorpay_order_id'   => $orderId,
            'razorpay_payment_id' => $paymentId,
        ]);

        return [
            'payment_id'          => (int) $payment['id'],
            'razorpay_order_id'   => $orderId,
            'razorpay_payment_id' => $paymentId,
            'status'              => 'paid',
            'subscription'        => $subscription,
        ];
    }

    /**
     * Process Razorpay webhook idempotently with HMAC signature check.
     *
     * @return array<string, mixed>
     */
    public function handleWebhook(string $rawBody, string $signatureHeader): array
    {
        if (! $this->gateway->verifyWebhookSignature($rawBody, $signatureHeader)) {
            throw new ApiException('Invalid webhook signature.', 401);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            throw new ApiException('Malformed webhook JSON payload.', 400);
        }

        $event         = (string) ($payload['event'] ?? '');
        $paymentEntity = $payload['payload']['payment']['entity'] ?? [];
        if (! is_array($paymentEntity) || empty($paymentEntity['order_id'])) {
            return ['event' => $event, 'processed' => false, 'reason' => 'No order_id in event'];
        }

        $orderId   = (string) $paymentEntity['order_id'];
        $rzpPayId  = (string) ($paymentEntity['id'] ?? '');
        $payment   = $this->paymentModel->where('razorpay_order_id', $orderId)->first();

        if (! is_array($payment)) {
            return ['event' => $event, 'processed' => false, 'reason' => 'Order not found'];
        }

        if (in_array($event, ['payment.captured', 'order.paid'], true)) {
            $expectedPaise = (int) round((float) $payment['amount'] * 100);
            $capturedPaise = (int) ($paymentEntity['amount'] ?? 0);
            if ($capturedPaise > 0 && $capturedPaise !== $expectedPaise) {
                throw new ApiException('Captured amount mismatch.', 400);
            }

            if ($payment['status'] === 'paid') {
                return [
                    'event'             => $event,
                    'processed'         => true,
                    'already_processed' => true,
                    'payment_id'        => (int) $payment['id'],
                ];
            }

            $subscription = $this->activateSubscriptionForPayment($payment, $rzpPayId, $payload);

            return [
                'event'             => $event,
                'processed'         => true,
                'already_processed' => false,
                'payment_id'        => (int) $payment['id'],
                'subscription_id'   => $subscription['subscription_id'],
            ];
        }

        if ($event === 'payment.failed' && $payment['status'] === 'created') {
            $this->paymentModel->update($payment['id'], [
                'status'       => 'failed',
                'raw_response' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ]);

            return ['event' => $event, 'processed' => true];
        }

        return ['event' => $event, 'processed' => false];
    }

    /**
     * List user's payment history.
     *
     * @return list<array<string, mixed>>
     */
    public function listUserPayments(int $userId): array
    {
        $db   = Database::connect();
        $rows = $db->table('payments pay')
            ->select('pay.id, pay.plan_id, pay.razorpay_order_id, pay.razorpay_payment_id, pay.amount, pay.status, pay.created_at, p.name AS plan_name')
            ->join('plans p', 'p.id = pay.plan_id')
            ->where('pay.user_id', $userId)
            ->orderBy('pay.id', 'DESC')
            ->get()
            ->getResultArray();

        return array_map(static function (array $row): array {
            return [
                'id'                  => (int) $row['id'],
                'plan_id'             => (int) $row['plan_id'],
                'plan_name'           => $row['plan_name'],
                'razorpay_order_id'   => $row['razorpay_order_id'],
                'razorpay_payment_id' => $row['razorpay_payment_id'],
                'amount'              => (float) $row['amount'],
                'status'              => $row['status'],
                'invoice_url'         => $row['status'] === 'paid' ? '/api/v1/payments/' . $row['id'] . '/invoice' : null,
                'created_at'          => $row['created_at'],
            ];
        }, $rows);
    }

    /**
     * Mark payment paid and activate subscription idempotently inside a DB transaction.
     *
     * @param array<string, mixed> $payment
     * @param array<string, mixed> $rawPayload
     * @return array<string, mixed>
     */
    private function activateSubscriptionForPayment(array $payment, string $razorpayPaymentId, array $rawPayload): array
    {
        $userId = (int) $payment['user_id'];
        $planId = (int) $payment['plan_id'];

        if ($payment['status'] === 'paid') {
            return $this->subscriptionService->getOrProvisionActiveSubscription($userId);
        }

        $plan = $this->planModel->find($planId);
        if (! is_array($plan)) {
            throw new ApiException('Plan associated with payment no longer exists.', 404);
        }

        $db = Database::connect();
        $db->transBegin();

        try {
            $this->paymentModel->update($payment['id'], [
                'razorpay_payment_id' => $razorpayPaymentId,
                'status'              => 'paid',
                'raw_response'        => json_encode($rawPayload, JSON_UNESCAPED_UNICODE),
            ]);

            // Expire any existing active subscription before activating the new paid plan
            $this->subscriptionModel
                ->where('user_id', $userId)
                ->where('status', 'active')
                ->set(['status' => 'expired'])
                ->update();

            $startDate = date('Y-m-d');
            $days      = max(1, (int) $plan['duration_days']);
            $endDate   = date('Y-m-d', strtotime("+{$days} days"));

            $this->subscriptionModel->insert([
                'user_id'      => $userId,
                'plan_id'      => $planId,
                'start_date'   => $startDate,
                'end_date'     => $endDate,
                'jobs_used'    => 0,
                'unlocks_used' => 0,
                'status'       => 'active',
            ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new ApiException('Failed to activate subscription.', 500);
            }

            $db->transCommit();
        } catch (ApiException $e) {
            $db->transRollback();
            throw $e;
        }

        return $this->subscriptionService->getOrProvisionActiveSubscription($userId);
    }
}
