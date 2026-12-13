<?php

use App\Database\Seeds\AdminUserSeeder;
use App\Libraries\JwtService;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class AuthEmailOtpTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = AdminUserSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        service('cache')->clean();
        service('throttler')->remove('otp_ip_' . md5('0.0.0.0'));
        service('throttler')->remove('otp_ip_' . md5('127.0.0.1'));
        service('authContext')->clear();
    }

    public function testEmailOtpLoginAutoCreatesUserAndRotatesTokens(): void
    {
        $sendResp = $this->withBodyFormat('json')
            ->post('api/v1/auth/send-otp', [
                'email' => 'seeker1@example.com',
                'role'  => 'job_seeker',
            ]);

        $sendResp->assertStatus(200);
        $sendJson = json_decode($sendResp->getJSON(), true);
        $this->assertTrue($sendJson['status']);

        $verifyResp = $this->withBodyFormat('json')
            ->post('api/v1/auth/verify-otp', [
                'email' => 'seeker1@example.com',
                'otp'   => '123456',
                'role'  => 'job_seeker',
            ]);

        $verifyResp->assertStatus(200);
        $verifyJson = json_decode($verifyResp->getJSON(), true);
        $this->assertTrue($verifyJson['status']);
        $this->assertTrue($verifyJson['data']['is_new_user']);
        $this->assertNotEmpty($verifyJson['data']['access_token']);
        $this->assertNotEmpty($verifyJson['data']['refresh_token']);
        $this->assertSame('job_seeker', $verifyJson['data']['user']['role']);

        $accessToken  = $verifyJson['data']['access_token'];
        $refreshToken = $verifyJson['data']['refresh_token'];

        // Authenticated /me check
        $meResp = $this->withHeaders(['Authorization' => 'Bearer ' . $accessToken])
            ->get('api/v1/me');
        $meResp->assertStatus(200);
        $meJson = json_decode($meResp->getJSON(), true);
        $this->assertSame('seeker1@example.com', $meJson['data']['email']);
        $this->assertArrayHasKey('seeker_profile', $meJson['data']);

        // Refresh token rotation
        $refreshResp = $this->withBodyFormat('json')
            ->post('api/v1/auth/refresh', ['refresh_token' => $refreshToken]);
        $refreshResp->assertStatus(200);
        $refreshJson = json_decode($refreshResp->getJSON(), true);
        $newRefresh  = $refreshJson['data']['refresh_token'];
        $this->assertNotSame($refreshToken, $newRefresh);

        // Old refresh token is now invalid
        $reuseResp = $this->withBodyFormat('json')
            ->post('api/v1/auth/refresh', ['refresh_token' => $refreshToken]);
        $reuseResp->assertStatus(401);

        // Logout revokes active refresh token
        $logoutResp = $this->withBodyFormat('json')
            ->post('api/v1/auth/logout', ['refresh_token' => $newRefresh]);
        $logoutResp->assertStatus(200);

        $afterLogoutResp = $this->withBodyFormat('json')
            ->post('api/v1/auth/refresh', ['refresh_token' => $newRefresh]);
        $afterLogoutResp->assertStatus(401);
    }

    public function testExpiredOtpIsRejected(): void
    {
        $this->withBodyFormat('json')->post('api/v1/auth/send-otp', [
            'email' => 'expired@example.com',
            'role'  => 'employer',
        ])->assertStatus(200);

        $this->db->table('otp_requests')
            ->where('email', 'expired@example.com')
            ->update(['expires_at' => date('Y-m-d H:i:s', time() - 600)]);

        $resp = $this->withBodyFormat('json')->post('api/v1/auth/verify-otp', [
            'email' => 'expired@example.com',
            'otp'   => '123456',
            'role'  => 'employer',
        ]);

        $resp->assertStatus(400);
        $json = json_decode($resp->getJSON(), true);
        $this->assertFalse($json['status']);
        $this->assertStringContainsString('expired', strtolower($json['message']));
    }

    public function testWrongOtpIncrementsAttemptsAndLocksAfterFiveTries(): void
    {
        $this->withBodyFormat('json')->post('api/v1/auth/send-otp', [
            'email' => 'wrongotp@example.com',
            'role'  => 'job_seeker',
        ])->assertStatus(200);

        for ($i = 1; $i <= 5; $i++) {
            $resp = $this->withBodyFormat('json')->post('api/v1/auth/verify-otp', [
                'email' => 'wrongotp@example.com',
                'otp'   => '000000',
                'role'  => 'job_seeker',
            ]);
            $resp->assertStatus(400);
            $json = json_decode($resp->getJSON(), true);
            $this->assertSame(5 - $i, $json['data']['remaining_attempts']);
        }

        // 6th attempt even with right OTP must be locked
        $lockedResp = $this->withBodyFormat('json')->post('api/v1/auth/verify-otp', [
            'email' => 'wrongotp@example.com',
            'otp'   => '123456',
            'role'  => 'job_seeker',
        ]);
        $lockedResp->assertStatus(429);
    }

    public function testSameEmailCooldownEnforced(): void
    {
        $this->withBodyFormat('json')->post('api/v1/auth/send-otp', [
            'email' => 'cooldown@example.com',
            'role'  => 'job_seeker',
        ])->assertStatus(200);

        $secondResp = $this->withBodyFormat('json')->post('api/v1/auth/send-otp', [
            'email' => 'cooldown@example.com',
            'role'  => 'job_seeker',
        ]);
        $secondResp->assertStatus(429);
    }

    public function testBlockedUserCannotSendOtpVerifyOrUseExistingJwt(): void
    {
        $userModel = new UserModel();
        $userId    = (int) $userModel->insert([
            'role'   => 'job_seeker',
            'email'  => 'blocked@example.com',
            'status' => 'blocked',
        ], true);

        $sendResp = $this->withBodyFormat('json')->post('api/v1/auth/send-otp', [
            'email' => 'blocked@example.com',
            'role'  => 'job_seeker',
        ]);
        $sendResp->assertStatus(403);

        $user  = $userModel->find($userId);
        $token = (new JwtService())->issueAccessToken($user);

        $meResp = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->get('api/v1/me');
        $meResp->assertStatus(403);
    }

    public function testAdminSessionLoginWorksAndRejectsBadPassword(): void
    {
        $loginPage = $this->get('admin/login');
        $loginPage->assertStatus(200);

        $badResp = $this->post('admin/login', [
            csrf_token() => csrf_hash(),
            'email'      => 'admin@jobsathi.in',
            'password'   => 'WrongPass123',
        ]);
        $badResp->assertRedirect();
        $this->assertNull(session()->get('admin_user_id'));

        $okResp = $this->post('admin/login', [
            csrf_token() => csrf_hash(),
            'email'      => 'admin@jobsathi.in',
            'password'   => 'Admin@123',
        ]);
        $okResp->assertRedirectTo('/admin');
        $this->assertNotEmpty(session()->get('admin_user_id'));

        $dashResp = $this->withSession([
            'admin_user_id' => session()->get('admin_user_id'),
            'admin_name'    => session()->get('admin_name'),
            'admin_email'   => session()->get('admin_email'),
        ])->get('admin');
        $dashResp->assertStatus(200);
        $dashResp->assertSee('JobSathi Admin');
        $dashResp->assertSee('Dashboard');
    }

    public function testLegacyPlaintextAdminPasswordIsUpgradedAfterSuccessfulLogin(): void
    {
        $userModel = model(UserModel::class);
        $admin     = $userModel->findByEmail('admin@jobsathi.in');
        $password  = 'LegacyAdminPass123';

        $this->assertNotNull($admin);
        $userModel->update($admin->id, ['password' => $password]);

        $loggedIn = (new \App\Services\AuthService())->attemptAdminLogin($admin->email, $password);
        $upgraded = $userModel->find($admin->id);

        $this->assertSame($admin->id, $loggedIn->id);
        $this->assertNotSame($password, $upgraded->password);
        $this->assertTrue(password_verify($password, $upgraded->password));
    }

    public function testRoleFilterBlocksMismatchedRole(): void
    {
        $userModel = new UserModel();
        $userId    = (int) $userModel->insert([
            'role'   => 'job_seeker',
            'email'  => 'rolecheck@example.com',
            'status' => 'active',
        ], true);

        $user = $userModel->find($userId);
        service('authContext')->setUser($user);

        $filter   = new \App\Filters\RoleFilter();
        $request  = service('incomingrequest');
        $response = $filter->before($request, ['employer']);

        $this->assertInstanceOf(\CodeIgniter\HTTP\ResponseInterface::class, $response);
        $this->assertSame(403, $response->getStatusCode());
        $body = json_decode($response->getBody(), true);
        $this->assertFalse($body['status']);
    }

    public function testIpRateLimitBlocksExcessiveOtpRequests(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $resp = $this->withBodyFormat('json')->post('api/v1/auth/send-otp', [
                'email' => "ratelimit{$i}@example.com",
                'role'  => 'job_seeker',
            ]);
            $resp->assertStatus(200);
        }

        $blockedResp = $this->withBodyFormat('json')->post('api/v1/auth/send-otp', [
            'email' => 'ratelimit11@example.com',
            'role'  => 'job_seeker',
        ]);
        $blockedResp->assertStatus(429);
    }
}
