<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Libraries\JwtService;
use App\Libraries\RazorpayGateway;
use App\Libraries\RazorpayGatewayInterface;
use App\Models\PaymentModel;
use App\Models\PlanModel;
use App\Models\SubscriptionModel;
use App\Models\UserModel;
use App\Services\SubscriptionService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/**
 * @internal
 */
final class PaymentAndPlanTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        service('authContext')->clear();
        Services::injectMock('razorpayGateway', $this->makeStubGateway());
    }

    public function testPlansListServerSideOrderAmountVerifyAndInvoicePdf(): void
    {
        [$empId, $empToken] = $this->createEmployerWithToken('pay.emp@example.com');
        [, $otherToken]     = $this->createEmployerWithToken('other.emp@example.com');

        // 1. List employer plans
        $plansResp = $this->get('api/v1/plans?for=employer');
        $plansResp->assertStatus(200);
        $plans = json_decode($plansResp->getJSON(), true)['data']['items'];
        $this->assertCount(4, $plans);

        $freePlan  = $plans[0];
        $basicPlan = $plans[1];
        $this->assertSame('Free', $freePlan['name']);
        $this->assertSame('Basic', $basicPlan['name']);

        // Free plan order rejected
        $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/payments/create-order', ['plan_id' => $freePlan['id']])
            ->assertStatus(422);

        // 2. Create order ignores client amount and uses DB plan price (499.00)
        $orderResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/payments/create-order', [
                'plan_id' => $basicPlan['id'],
                'amount'  => 1, // tampered client amount must be ignored
            ]);
        $orderResp->assertStatus(201);
        $orderData = json_decode($orderResp->getJSON(), true)['data'];
        $this->assertSame(499.0, (float) $orderData['amount']);
        $this->assertSame(49900, (int) $orderData['amount_paise']);

        $orderId   = $orderData['razorpay_order_id'];
        $paymentId = $orderData['payment_id'];
        $rzpPayId  = 'pay_test_123456';

        // 3. IDOR check: another user cannot verify this order
        $validSig = hash_hmac('sha256', $orderId . '|' . $rzpPayId, env('razorpay.keySecret'));
        $this->withHeaders(['Authorization' => 'Bearer ' . $otherToken])
            ->withBodyFormat('json')
            ->post('api/v1/payments/verify', [
                'razorpay_order_id'   => $orderId,
                'razorpay_payment_id' => $rzpPayId,
                'razorpay_signature'  => $validSig,
            ])
            ->assertStatus(403);

        // 4. Invalid signature fails
        $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/payments/verify', [
                'razorpay_order_id'   => $orderId,
                'razorpay_payment_id' => $rzpPayId,
                'razorpay_signature'  => 'bad_signature',
            ])
            ->assertStatus(400);

        // 5. Valid signature verifies payment and activates Basic plan
        $verifyResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/payments/verify', [
                'razorpay_order_id'   => $orderId,
                'razorpay_payment_id' => $rzpPayId,
                'razorpay_signature'  => $validSig,
            ]);
        $verifyResp->assertStatus(200);
        $verifyJson = json_decode($verifyResp->getJSON(), true);
        $this->assertSame('paid', $verifyJson['data']['status']);
        $this->assertSame('Basic', $verifyJson['data']['subscription']['plan_name']);
        $this->assertSame(5, $verifyJson['data']['subscription']['job_posts_limit']);
        $this->assertSame(25, $verifyJson['data']['subscription']['contact_unlock_limit']);

        // 6. Current subscription reflects Basic plan
        $currResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->get('api/v1/subscription/current');
        $currResp->assertStatus(200);
        $this->assertSame('Basic', json_decode($currResp->getJSON(), true)['data']['plan_name']);

        // 7. Invoice PDF endpoint generates valid %PDF output
        $invResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->get("api/v1/payments/{$paymentId}/invoice");
        $invResp->assertStatus(200);
        $this->assertStringContainsString('application/pdf', $invResp->response()->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $invResp->response()->getBody());
    }

    public function testWebhookSignatureAndIdempotentActivation(): void
    {
        [$empId, $empToken] = $this->createEmployerWithToken('webhook.emp@example.com');
        $proPlan            = model(PlanModel::class)->where('name', 'Pro')->first();

        $orderResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/payments/create-order', ['plan_id' => (int) $proPlan['id']]);
        $orderResp->assertStatus(201);
        $orderId = json_decode($orderResp->getJSON(), true)['data']['razorpay_order_id'];

        $payload = json_encode([
            'event'   => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id'       => 'pay_webhook_999',
                        'order_id' => $orderId,
                        'amount'   => 129900,
                    ],
                ],
            ],
        ]);

        // Bad signature -> 401
        $this->withBody($payload)
            ->withHeaders(['X-Razorpay-Signature' => 'invalid_sig', 'Content-Type' => 'application/json'])
            ->post('api/v1/payments/webhook')
            ->assertStatus(401);

        $sig = hash_hmac('sha256', $payload, env('razorpay.webhookSecret'));

        // First webhook activates subscription
        $wh1 = $this->withBody($payload)
            ->withHeaders(['X-Razorpay-Signature' => $sig, 'Content-Type' => 'application/json'])
            ->post('api/v1/payments/webhook');
        $wh1->assertStatus(200);
        $wh1Json = json_decode($wh1->getJSON(), true);
        $this->assertTrue($wh1Json['data']['processed']);
        $this->assertFalse($wh1Json['data']['already_processed']);

        // Second webhook is idempotent (no duplicate subscription)
        $wh2 = $this->withBody($payload)
            ->withHeaders(['X-Razorpay-Signature' => $sig, 'Content-Type' => 'application/json'])
            ->post('api/v1/payments/webhook');
        $wh2->assertStatus(200);
        $wh2Json = json_decode($wh2->getJSON(), true);
        $this->assertTrue($wh2Json['data']['already_processed']);

        $activeSubs = model(SubscriptionModel::class)
            ->where('user_id', $empId)
            ->where('status', 'active')
            ->countAllResults();
        $this->assertSame(1, $activeSubs);
    }

    public function testSubscriptionExpiryServiceMarksOverdueAsExpired(): void
    {
        [$empId] = $this->createEmployerWithToken('expire.emp@example.com');
        $plan    = model(PlanModel::class)->where('name', 'Basic')->first();

        $subId = (int) model(SubscriptionModel::class)->insert([
            'user_id'      => $empId,
            'plan_id'      => (int) $plan['id'],
            'start_date'   => date('Y-m-d', strtotime('-40 days')),
            'end_date'     => date('Y-m-d', strtotime('-1 day')),
            'jobs_used'    => 1,
            'unlocks_used' => 0,
            'status'       => 'active',
        ], true);

        $expired = (new SubscriptionService())->expireOverdueSubscriptions();
        $this->assertSame(1, $expired);

        $row = model(SubscriptionModel::class)->find($subId);
        $this->assertSame('expired', $row['status']);
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function createEmployerWithToken(string $email): array
    {
        $userModel = model(UserModel::class);
        $userId    = (int) $userModel->insert([
            'role'   => 'employer',
            'name'   => 'Test Employer',
            'email'  => $email,
            'status' => 'active',
        ], true);

        $user = $userModel->find($userId);

        return [$userId, (new JwtService())->issueAccessToken($user)];
    }

    private function makeStubGateway(): RazorpayGatewayInterface
    {
        $real = new RazorpayGateway();

        return new class ($real) implements RazorpayGatewayInterface {
            public function __construct(private readonly RazorpayGateway $real)
            {
            }

            public function createOrder(int $amountPaise, string $currency, string $receipt, array $notes = []): array
            {
                return [
                    'id'       => 'order_test_' . bin2hex(random_bytes(5)),
                    'amount'   => $amountPaise,
                    'currency' => $currency,
                    'receipt'  => $receipt,
                    'status'   => 'created',
                ];
            }

            public function verifyPaymentSignature(string $orderId, string $paymentId, string $signature): bool
            {
                return $this->real->verifyPaymentSignature($orderId, $paymentId, $signature);
            }

            public function verifyWebhookSignature(string $rawBody, string $signatureHeader): bool
            {
                return $this->real->verifyWebhookSignature($rawBody, $signatureHeader);
            }

            public function getKeyId(): string
            {
                return $this->real->getKeyId();
            }
        };
    }
}
