<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Libraries\FcmClientInterface;
use App\Libraries\JwtService;
use App\Models\CategoryModel;
use App\Models\CityModel;
use App\Models\CompanyModel;
use App\Models\DeviceTokenModel;
use App\Models\JobModel;
use App\Models\NotificationModel;
use App\Models\NotificationQueueModel;
use App\Models\PlanModel;
use App\Models\SeekerProfileModel;
use App\Models\SubscriptionModel;
use App\Models\UserModel;
use App\Services\EmployerService;
use App\Services\NotificationService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;

/**
 * @internal
 */
final class NotificationAndFcmTest extends CIUnitTestCase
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
    }

    public function testDeviceTokenRegistrationNotificationsListAndMarkRead(): void
    {
        [$userId, $token] = $this->createUserWithToken('job_seeker', 'notif.user@example.com');

        // Register FCM token
        $regResp = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->withBodyFormat('json')
            ->post('api/v1/device-token', [
                'fcm_token' => 'fcm_device_token_abc123456',
                'platform'  => 'android',
            ]);
        $regResp->assertStatus(200);

        Services::injectMock('fcmClient', $this->makeFcmStub(true));
        $svc = new NotificationService();
        $n1  = $svc->send($userId, 'First Alert', 'Body 1', 'general', ['foo' => 'bar']);
        $n2  = $svc->send($userId, 'Second Alert', 'Body 2', 'general');

        // List notifications -> 2 unread
        $listResp = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->get('api/v1/notifications');
        $listResp->assertStatus(200);
        $listJson = json_decode($listResp->getJSON(), true);
        $this->assertSame(2, $listJson['data']['unread_count']);
        $this->assertCount(2, $listJson['data']['items']);

        // Mark single notification read
        $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->patch("api/v1/notifications/{$n1}/read")
            ->assertStatus(200);

        $unreadResp = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->get('api/v1/notifications?unread_only=1');
        $unreadJson = json_decode($unreadResp->getJSON(), true);
        $this->assertSame(1, $unreadJson['data']['unread_count']);
        $this->assertSame($n2, $unreadJson['data']['items'][0]['id']);

        // Mark all read via read-all
        $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->post('api/v1/notifications/read-all')
            ->assertStatus(200);

        $afterAll = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->get('api/v1/notifications');
        $this->assertSame(0, json_decode($afterAll->getJSON(), true)['data']['unread_count']);
    }

    public function testFailedFcmQueuesForRetryAndProcessesWhenRecovered(): void
    {
        [$userId] = $this->createUserWithToken('job_seeker', 'retry.user@example.com');
        model(DeviceTokenModel::class)->insert([
            'user_id'   => $userId,
            'fcm_token' => 'fcm_transient_token_999',
            'platform'  => 'android',
        ]);

        // Simulate transient FCM failure
        $failingSvc = new NotificationService(null, null, null, $this->makeFcmStub(false, false, '503 Unavailable'));
        $failingSvc->send($userId, 'Retry Test', 'Should queue on failure', 'test');

        $queueModel = model(NotificationQueueModel::class);
        $queued     = $queueModel->where('user_id', $userId)->first();
        $this->assertNotNull($queued);
        $this->assertSame('pending', $queued['status']);
        $this->assertSame(1, (int) $queued['attempts']);

        // Make retry due now and process with succeeding FCM client
        $queueModel->update($queued['id'], ['next_retry_at' => date('Y-m-d H:i:s', strtotime('-1 minute'))]);

        $recoverSvc = new NotificationService(null, null, null, $this->makeFcmStub(true));
        $stats      = $recoverSvc->processRetryQueue(10);
        $this->assertSame(1, $stats['processed']);
        $this->assertSame(1, $stats['sent']);

        $after = $queueModel->find($queued['id']);
        $this->assertSame('sent', $after['status']);
    }

    public function testUnregisteredTokenIsRemovedAutomatically(): void
    {
        [$userId] = $this->createUserWithToken('job_seeker', 'stale.user@example.com');
        model(DeviceTokenModel::class)->insert([
            'user_id'   => $userId,
            'fcm_token' => 'fcm_stale_token_123456',
            'platform'  => 'android',
        ]);

        $svc = new NotificationService(null, null, null, $this->makeFcmStub(false, true, 'UNREGISTERED'));
        $svc->send($userId, 'Cleanup', 'Stale token test', 'test');

        $this->assertNull(model(DeviceTokenModel::class)->where('user_id', $userId)->first());
    }

    public function testTriggersStatusChangeModerationExpiryReminderAndDailyDigest(): void
    {
        Services::injectMock('fcmClient', $this->makeFcmStub(true));

        [$empId]    = $this->createUserWithToken('employer', 'trig.emp@example.com');
        [$seekerId] = $this->createUserWithToken('job_seeker', 'trig.seeker@example.com');

        $city     = model(CityModel::class)->first();
        $category = model(CategoryModel::class)->first();

        model(SeekerProfileModel::class)->insert([
            'user_id' => $seekerId,
            'city_id' => (int) $city['id'],
        ]);

        $companyId = (int) model(CompanyModel::class)->insert([
            'user_id' => $empId,
            'name'    => 'Trigger Corp',
        ], true);

        $jobId = (int) model(JobModel::class)->insert([
            'company_id'  => $companyId,
            'employer_id' => $empId,
            'category_id' => (int) $category['id'],
            'city_id'     => (int) $city['id'],
            'title'       => 'Delivery Partner',
            'slug'        => 'delivery-partner-' . bin2hex(random_bytes(3)),
            'description' => 'City delivery job.',
            'status'      => 'active',
        ], true);

        $appId = (int) $this->db->table('job_applications')->insert([
            'job_id'     => $jobId,
            'seeker_id'  => $seekerId,
            'status'     => 'applied',
            'applied_at' => date('Y-m-d H:i:s'),
        ], true);

        // 1. Shortlist trigger notifies seeker
        (new EmployerService())->updateApplicationStatus($empId, $appId, 'shortlisted', 'Welcome');
        $statusNotif = model(NotificationModel::class)
            ->where('user_id', $seekerId)
            ->where('type', 'application_status')
            ->first();
        $this->assertNotNull($statusNotif);

        // 2. Job moderation trigger notifies employer
        $notifSvc = new NotificationService();
        $notifSvc->notifyJobModeration($empId, $jobId, 'Delivery Partner', 'approved');
        $modNotif = model(NotificationModel::class)
            ->where('user_id', $empId)
            ->where('type', 'job_approved')
            ->first();
        $this->assertNotNull($modNotif);

        // 3. Plan expiry reminder (paid plan ending in 2 days)
        $basicPlan = model(PlanModel::class)->where('name', 'Basic')->first();
        model(SubscriptionModel::class)->insert([
            'user_id'      => $empId,
            'plan_id'      => (int) $basicPlan['id'],
            'start_date'   => date('Y-m-d', strtotime('-28 days')),
            'end_date'     => date('Y-m-d', strtotime('+2 days')),
            'jobs_used'    => 1,
            'unlocks_used' => 0,
            'status'       => 'active',
        ]);

        $this->assertSame(1, $notifSvc->sendPlanExpiryReminders(3));
        $this->assertSame(0, $notifSvc->sendPlanExpiryReminders(3)); // no duplicate same day

        // 4. Daily matching jobs digest
        $this->assertSame(1, $notifSvc->sendDailyMatchingJobsDigest());
        $this->assertSame(0, $notifSvc->sendDailyMatchingJobsDigest()); // no duplicate same day
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function createUserWithToken(string $role, string $email): array
    {
        $userModel = model(UserModel::class);
        $userId    = (int) $userModel->insert([
            'role'   => $role,
            'email'  => $email,
            'status' => 'active',
        ], true);

        $user = $userModel->find($userId);

        return [$userId, (new JwtService())->issueAccessToken($user)];
    }

    private function makeFcmStub(bool $success, bool $invalidToken = false, ?string $error = null): FcmClientInterface
    {
        return new class ($success, $invalidToken, $error) implements FcmClientInterface {
            public function __construct(
                private readonly bool $success,
                private readonly bool $invalidToken,
                private readonly ?string $error
            ) {
            }

            public function sendToToken(string $fcmToken, string $title, string $body, string $type = 'general', array $data = []): array
            {
                return [
                    'success'       => $this->success,
                    'invalid_token' => $this->invalidToken,
                    'error'         => $this->error,
                ];
            }
        };
    }
}
