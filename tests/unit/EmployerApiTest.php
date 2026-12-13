<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Libraries\JwtService;
use App\Models\CategoryModel;
use App\Models\CityModel;
use App\Models\PlanModel;
use App\Models\SeekerProfileModel;
use App\Models\SettingModel;
use App\Models\SubscriptionModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class EmployerApiTest extends CIUnitTestCase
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

    public function testCompanySetupAndPlanLimitedJobCreationWithAutoApprove(): void
    {
        [$empId, $empToken] = $this->createUserWithToken('employer', 'emp1@example.com');
        $city               = model(CityModel::class)->first();
        $category           = model(CategoryModel::class)->first();

        // Posting before company setup fails
        $noCompanyResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/jobs', [
                'category_id' => (int) $category['id'],
                'city_id'     => (int) $city['id'],
                'title'       => 'Delivery Rider',
                'description' => 'Deliver parcels across city.',
            ]);
        $noCompanyResp->assertStatus(422);

        // Setup company
        $compResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/company', [
                'name'     => 'QuickLogistics Pvt Ltd',
                'industry' => 'Logistics',
                'city_id'  => (int) $city['id'],
            ]);
        $compResp->assertStatus(200);
        $compJson = json_decode($compResp->getJSON(), true);
        $this->assertSame('QuickLogistics Pvt Ltd', $compJson['data']['name']);

        // First job on Free plan => status pending (auto_approve_jobs = 0)
        $job1Resp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/jobs', [
                'category_id' => (int) $category['id'],
                'city_id'     => (int) $city['id'],
                'title'       => 'Delivery Rider Needed',
                'description' => 'Full time delivery rider with bike.',
                'salary_min'  => 15000,
                'salary_max'  => 20000,
                'skills'      => ['Two-Wheeler Riding', 'Parcel Delivery'],
            ]);
        $job1Resp->assertStatus(201);
        $job1Json = json_decode($job1Resp->getJSON(), true);
        $this->assertSame('pending', $job1Json['data']['status']);

        // Second job on Free plan exceeds 1-job limit
        $job2Resp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/jobs', [
                'category_id' => (int) $category['id'],
                'city_id'     => (int) $city['id'],
                'title'       => 'Warehouse Helper',
                'description' => 'Packing and sorting.',
            ]);
        $job2Resp->assertStatus(403);

        // Upgrade to Basic plan and enable auto_approve_jobs
        $this->activatePlan($empId, 'Basic');
        model(SettingModel::class)->setValue('auto_approve_jobs', '1');

        $job3Resp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/jobs', [
                'category_id' => (int) $category['id'],
                'city_id'     => (int) $city['id'],
                'title'       => 'Warehouse Supervisor',
                'description' => 'Manage inventory and staff.',
            ]);
        $job3Resp->assertStatus(201);
        $job3Json = json_decode($job3Resp->getJSON(), true);
        $this->assertSame('active', $job3Json['data']['status']);
    }

    public function testJobStatusTransitionsAndIdorProtection(): void
    {
        [$empAId, $empAToken] = $this->createUserWithToken('employer', 'empa@example.com');
        [, $empBToken]        = $this->createUserWithToken('employer', 'empb@example.com');
        $city                 = model(CityModel::class)->first();
        $category             = model(CategoryModel::class)->first();

        model(SettingModel::class)->setValue('auto_approve_jobs', '1');
        $this->withHeaders(['Authorization' => 'Bearer ' . $empAToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/company', ['name' => 'Alpha Co'])
            ->assertStatus(200);

        $jobResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empAToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/jobs', [
                'category_id' => (int) $category['id'],
                'city_id'     => (int) $city['id'],
                'title'       => 'Office Assistant',
                'description' => 'Support office tasks.',
            ]);
        $jobId = json_decode($jobResp->getJSON(), true)['data']['id'];

        // Employer B cannot edit or change status of Employer A's job
        $this->withHeaders(['Authorization' => 'Bearer ' . $empBToken])
            ->withBodyFormat('json')
            ->put("api/v1/employer/jobs/{$jobId}", ['title' => 'Hacked'])
            ->assertStatus(403);

        $this->withHeaders(['Authorization' => 'Bearer ' . $empBToken])
            ->withBodyFormat('json')
            ->patch("api/v1/employer/jobs/{$jobId}/status", ['action' => 'pause'])
            ->assertStatus(403);

        // Pause -> Reopen -> Close
        $pause = $this->withHeaders(['Authorization' => 'Bearer ' . $empAToken])
            ->withBodyFormat('json')
            ->patch("api/v1/employer/jobs/{$jobId}/status", ['action' => 'pause']);
        $pause->assertStatus(200);
        $this->assertSame('paused', json_decode($pause->getJSON(), true)['data']['status']);

        $reopen = $this->withHeaders(['Authorization' => 'Bearer ' . $empAToken])
            ->withBodyFormat('json')
            ->patch("api/v1/employer/jobs/{$jobId}/status", ['action' => 'reopen']);
        $reopen->assertStatus(200);
        $this->assertSame('active', json_decode($reopen->getJSON(), true)['data']['status']);

        $close = $this->withHeaders(['Authorization' => 'Bearer ' . $empAToken])
            ->withBodyFormat('json')
            ->patch("api/v1/employer/jobs/{$jobId}/status", ['action' => 'close']);
        $close->assertStatus(200);
        $this->assertSame('closed', json_decode($close->getJSON(), true)['data']['status']);
    }

    public function testApplicantsPhoneMaskingContactUnlockDashboardAndCandidateSearch(): void
    {
        [$empId, $empToken] = $this->createUserWithToken('employer', 'emphr@example.com');
        [$seekerId]         = $this->createUserWithToken('job_seeker', 'candidate@example.com', '9876543210', 'Suresh Yadav');

        $city     = model(CityModel::class)->first();
        $category = model(CategoryModel::class)->where('name', 'Driver')->first();

        model(SeekerProfileModel::class)->insert([
            'user_id'                  => $seekerId,
            'gender'                   => 'male',
            'city_id'                  => (int) $city['id'],
            'education'                => '10th Pass',
            'experience_years'         => 3.0,
            'expected_salary'          => 16000,
            'skills'                   => json_encode(['Driving (LMV)', 'Google Maps Navigation']),
            'profile_complete_percent' => 70,
        ]);

        model(SettingModel::class)->setValue('auto_approve_jobs', '1');
        $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/company', ['name' => 'Metro Cabs'])
            ->assertStatus(200);

        $jobResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/jobs', [
                'category_id' => (int) $category['id'],
                'city_id'     => (int) $city['id'],
                'title'       => 'Car Driver',
                'description' => 'Commercial cab driver.',
            ]);
        $jobId = (int) json_decode($jobResp->getJSON(), true)['data']['id'];

        $appId = (int) $this->db->table('job_applications')->insert([
            'job_id'     => $jobId,
            'seeker_id'  => $seekerId,
            'status'     => 'applied',
            'applied_at' => date('Y-m-d H:i:s'),
        ], true);

        // Candidate search masks phone before unlock
        $searchResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->get("api/v1/employer/candidates/search?city={$city['id']}&experience=2&salary=18000&skills=Driving");
        $searchResp->assertStatus(200);
        $searchJson = json_decode($searchResp->getJSON(), true);
        $this->assertCount(1, $searchJson['data']['items']);
        $this->assertFalse($searchJson['data']['items'][0]['is_contact_unlocked']);
        $this->assertSame('98******10', $searchJson['data']['items'][0]['phone']);

        // Applicants list masks phone before unlock
        $appResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->get("api/v1/employer/jobs/{$jobId}/applicants?status=applied&experience=2&city={$city['id']}");
        $appResp->assertStatus(200);
        $appJson = json_decode($appResp->getJSON(), true);
        $this->assertSame('98******10', $appJson['data']['items'][0]['phone']);

        // Free plan has 0 unlocks => 403
        $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/unlock-contact', ['seeker_id' => $seekerId, 'job_id' => $jobId])
            ->assertStatus(403);

        // Upgrade to Basic (25 unlocks) => unlock succeeds & decrements count
        $this->activatePlan($empId, 'Basic');
        $unlockResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/unlock-contact', ['seeker_id' => $seekerId, 'job_id' => $jobId]);
        $unlockResp->assertStatus(200);
        $unlockJson = json_decode($unlockResp->getJSON(), true);
        $this->assertSame('9876543210', $unlockJson['data']['phone']);
        $this->assertSame(24, $unlockJson['data']['unlocks_remaining']);

        // Repeat unlock is idempotent (still 24 remaining)
        $repeatResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->post('api/v1/employer/unlock-contact', ['seeker_id' => $seekerId]);
        $repeatResp->assertStatus(200);
        $repeatJson = json_decode($repeatResp->getJSON(), true);
        $this->assertTrue($repeatJson['data']['already_unlocked']);
        $this->assertSame(24, $repeatJson['data']['unlocks_remaining']);

        // Applicants list now shows unmasked phone
        $appUnlocked = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->get("api/v1/employer/jobs/{$jobId}/applicants");
        $this->assertSame('9876543210', json_decode($appUnlocked->getJSON(), true)['data']['items'][0]['phone']);

        // Shortlist applicant with note
        $shortlist = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->withBodyFormat('json')
            ->patch("api/v1/employer/applications/{$appId}", [
                'status' => 'shortlisted',
                'note'   => 'Call for interview on Monday.',
            ]);
        $shortlist->assertStatus(200);
        $this->assertSame('shortlisted', json_decode($shortlist->getJSON(), true)['data']['status']);

        // Dashboard metrics
        $dashResp = $this->withHeaders(['Authorization' => 'Bearer ' . $empToken])
            ->get('api/v1/employer/dashboard');
        $dashResp->assertStatus(200);
        $dashJson = json_decode($dashResp->getJSON(), true);
        $this->assertSame(1, $dashJson['data']['active_jobs']);
        $this->assertSame(1, $dashJson['data']['total_applicants']);
        $this->assertSame(1, $dashJson['data']['shortlisted_applicants']);
        $this->assertSame('Basic', $dashJson['data']['plan_remaining']['plan_name']);
        $this->assertSame(24, $dashJson['data']['plan_remaining']['unlocks_remaining']);
    }

    public function testJobSeekerCannotAccessEmployerRoutes(): void
    {
        [, $seekerToken] = $this->createUserWithToken('job_seeker', 'seeker.only@example.com');

        $this->withHeaders(['Authorization' => 'Bearer ' . $seekerToken])
            ->get('api/v1/employer/dashboard')
            ->assertStatus(403);
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function createUserWithToken(string $role, string $email, ?string $phone = null, ?string $name = null): array
    {
        $userModel = model(UserModel::class);
        $userId    = (int) $userModel->insert([
            'role'   => $role,
            'email'  => $email,
            'phone'  => $phone,
            'name'   => $name,
            'status' => 'active',
        ], true);

        $user = $userModel->find($userId);

        return [$userId, (new JwtService())->issueAccessToken($user)];
    }

    private function activatePlan(int $userId, string $planName): void
    {
        $plan = model(PlanModel::class)->where('name', $planName)->first();
        $subM = model(SubscriptionModel::class);
        $subM->where('user_id', $userId)->where('status', 'active')->set(['status' => 'expired'])->update();

        $subM->insert([
            'user_id'      => $userId,
            'plan_id'      => (int) $plan['id'],
            'start_date'   => date('Y-m-d'),
            'end_date'     => date('Y-m-d', strtotime('+' . (int) $plan['duration_days'] . ' days')),
            'jobs_used'    => 0,
            'unlocks_used' => 0,
            'status'       => 'active',
        ]);
    }
}
