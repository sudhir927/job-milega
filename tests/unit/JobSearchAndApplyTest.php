<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Libraries\JwtService;
use App\Models\BannerModel;
use App\Models\CategoryModel;
use App\Models\CityModel;
use App\Models\CompanyModel;
use App\Models\JobModel;
use App\Models\NotificationModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class JobSearchAndApplyTest extends CIUnitTestCase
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

    public function testPublicJobSearchFiltersSortingAndHidesPendingJobs(): void
    {
        [$empId]    = $this->createUserWithToken('employer', 'search.emp@example.com');
        $companyId  = $this->createCompany($empId, 'SwiftHire');
        $cities     = model(CityModel::class)->findAll(2);
        $categories = model(CategoryModel::class)->findAll(2);

        $job1Id = $this->createJob($companyId, $empId, (int) $categories[0]['id'], (int) $cities[0]['id'], [
            'title'          => 'Delivery Executive Bike',
            'description'    => 'Fast parcel delivery in South Delhi.',
            'salary_min'     => 15000,
            'salary_max'     => 18000,
            'job_type'       => 'full_time',
            'experience_min' => 0.0,
            'status'         => 'active',
        ]);

        $job2Id = $this->createJob($companyId, $empId, (int) $categories[1]['id'], (int) $cities[1]['id'], [
            'title'          => 'Senior Cab Driver',
            'description'    => 'Night shift luxury cab driver.',
            'salary_min'     => 22000,
            'salary_max'     => 28000,
            'job_type'       => 'shift',
            'experience_min' => 2.0,
            'is_featured'    => 1,
            'status'         => 'active',
        ]);

        // Pending job must stay hidden
        $pendingId = $this->createJob($companyId, $empId, (int) $categories[0]['id'], (int) $cities[0]['id'], [
            'title'  => 'Pending Secret Job',
            'status' => 'pending',
        ]);

        $allResp = $this->get('api/v1/jobs?sort=salary');
        $allResp->assertStatus(200);
        $allJson = json_decode($allResp->getJSON(), true);
        $this->assertCount(2, $allJson['data']['items']);
        $this->assertSame($job2Id, $allJson['data']['items'][0]['id']);

        // Pending job detail returns 404
        $this->get("api/v1/jobs/{$pendingId}")->assertStatus(404);

        // Filter by keyword + city + salary + experience + posted_within
        $filtered = $this->get("api/v1/jobs?q=Delivery&city_id={$cities[0]['id']}&salary_min=16000&experience=1&posted_within=7");
        $filtered->assertStatus(200);
        $fJson = json_decode($filtered->getJSON(), true);
        $this->assertCount(1, $fJson['data']['items']);
        $this->assertSame($job1Id, $fJson['data']['items'][0]['id']);
    }

    public function testJobDetailViewsApplyDuplicateBlockAndEmployerNotification(): void
    {
        [$empId]                   = $this->createUserWithToken('employer', 'apply.emp@example.com');
        [$seekerId, $seekerToken]  = $this->createUserWithToken('job_seeker', 'apply.seeker@example.com', '9876543210', 'Amit Sharma');
        $companyId                 = $this->createCompany($empId, 'Apex Services');
        $city                      = model(CityModel::class)->first();
        $category                  = model(CategoryModel::class)->first();

        $jobId = $this->createJob($companyId, $empId, (int) $category['id'], (int) $city['id'], [
            'title'  => 'Office Helper',
            'status' => 'active',
        ]);

        // Guest views job -> views_count increments to 1
        $guestView = $this->get("api/v1/jobs/{$jobId}");
        $guestView->assertStatus(200);
        $guestJson = json_decode($guestView->getJSON(), true);
        $this->assertSame(1, $guestJson['data']['views_count']);
        $this->assertFalse($guestJson['data']['is_applied']);

        // Seeker applies
        $applyResp = $this->withHeaders(['Authorization' => 'Bearer ' . $seekerToken])
            ->post("api/v1/jobs/{$jobId}/apply");
        $applyResp->assertStatus(201);

        // Duplicate apply blocked with 409
        $dupResp = $this->withHeaders(['Authorization' => 'Bearer ' . $seekerToken])
            ->post("api/v1/jobs/{$jobId}/apply");
        $dupResp->assertStatus(409);

        // Employer received notification
        $notif = model(NotificationModel::class)->where('user_id', $empId)->first();
        $this->assertNotNull($notif);
        $this->assertSame('new_application', $notif['type']);

        // Authenticated seeker detail reflects is_applied=true and incremented applies_count
        service('authContext')->clear();
        $seekerView = $this->withHeaders(['Authorization' => 'Bearer ' . $seekerToken])
            ->get("api/v1/jobs/{$jobId}");
        $seekerView->assertStatus(200);
        $svJson = json_decode($seekerView->getJSON(), true);
        $this->assertTrue($svJson['data']['is_applied']);
        $this->assertSame(1, $svJson['data']['applies_count']);

        // Seeker applications list
        $appsResp = $this->withHeaders(['Authorization' => 'Bearer ' . $seekerToken])
            ->get('api/v1/seeker/applications');
        $appsResp->assertStatus(200);
        $appsJson = json_decode($appsResp->getJSON(), true);
        $this->assertCount(1, $appsJson['data']['items']);
        $this->assertSame('applied', $appsJson['data']['items'][0]['status']);
    }

    public function testSaveUnsaveSimilarReportAndHomeFeed(): void
    {
        [$empId]                  = $this->createUserWithToken('employer', 'home.emp@example.com');
        [, $seekerToken]          = $this->createUserWithToken('job_seeker', 'home.seeker@example.com');
        $companyId                = $this->createCompany($empId, 'HomeCorp');
        $city                     = model(CityModel::class)->first();
        $category                 = model(CategoryModel::class)->first();

        model(BannerModel::class)->insert([
            'title'      => 'Top Delivery Jobs',
            'image'      => 'banners/delivery.jpg',
            'link'       => '/jobs',
            'is_active'  => 1,
            'sort_order' => 1,
        ]);

        $job1Id = $this->createJob($companyId, $empId, (int) $category['id'], (int) $city['id'], [
            'title'       => 'Warehouse Picker',
            'is_featured' => 1,
            'status'      => 'active',
        ]);
        $job2Id = $this->createJob($companyId, $empId, (int) $category['id'], (int) $city['id'], [
            'title'  => 'Warehouse Loader',
            'status' => 'active',
        ]);

        // Save job
        $this->withHeaders(['Authorization' => 'Bearer ' . $seekerToken])
            ->post("api/v1/jobs/{$job1Id}/save")
            ->assertStatus(200);

        $savedResp = $this->withHeaders(['Authorization' => 'Bearer ' . $seekerToken])
            ->get('api/v1/seeker/saved-jobs');
        $savedResp->assertStatus(200);
        $this->assertCount(1, json_decode($savedResp->getJSON(), true)['data']['items']);

        // Unsave job
        $this->withHeaders(['Authorization' => 'Bearer ' . $seekerToken])
            ->delete("api/v1/jobs/{$job1Id}/save")
            ->assertStatus(200);

        $savedAfter = $this->withHeaders(['Authorization' => 'Bearer ' . $seekerToken])
            ->get('api/v1/seeker/saved-jobs');
        $this->assertCount(0, json_decode($savedAfter->getJSON(), true)['data']['items']);

        // Similar jobs returns job2Id
        $similarResp = $this->get("api/v1/jobs/{$job1Id}/similar");
        $similarResp->assertStatus(200);
        $simItems = json_decode($similarResp->getJSON(), true)['data']['items'];
        $this->assertCount(1, $simItems);
        $this->assertSame($job2Id, $simItems[0]['id']);

        // Report job (and block duplicate open report)
        $this->withHeaders(['Authorization' => 'Bearer ' . $seekerToken])
            ->withBodyFormat('json')
            ->post("api/v1/jobs/{$job1Id}/report", ['reason' => 'Fake salary or deposit asked'])
            ->assertStatus(201);

        $this->withHeaders(['Authorization' => 'Bearer ' . $seekerToken])
            ->withBodyFormat('json')
            ->post("api/v1/jobs/{$job1Id}/report", ['reason' => 'Duplicate report'])
            ->assertStatus(409);

        // Home feed combines banners, categories, featured jobs, latest jobs
        service('authContext')->clear();
        $homeResp = $this->get('api/v1/home');
        $homeResp->assertStatus(200);
        $homeJson = json_decode($homeResp->getJSON(), true);
        $this->assertCount(1, $homeJson['data']['banners']);
        $this->assertCount(20, $homeJson['data']['categories']);
        $this->assertCount(1, $homeJson['data']['featured_jobs']);
        $this->assertCount(2, $homeJson['data']['latest_jobs']);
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

    private function createCompany(int $employerId, string $name): int
    {
        return (int) model(CompanyModel::class)->insert([
            'user_id'     => $employerId,
            'name'        => $name,
            'is_verified' => 1,
        ], true);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function createJob(int $companyId, int $employerId, int $categoryId, int $cityId, array $overrides = []): int
    {
        $defaults = [
            'company_id'     => $companyId,
            'employer_id'    => $employerId,
            'category_id'    => $categoryId,
            'city_id'        => $cityId,
            'title'          => 'Sample Job',
            'slug'           => 'sample-job-' . bin2hex(random_bytes(3)),
            'description'    => 'Sample description for job.',
            'salary_min'     => 12000,
            'salary_max'     => 18000,
            'salary_type'    => 'monthly',
            'job_type'       => 'full_time',
            'experience_min' => 0.0,
            'gender_pref'    => 'any',
            'openings'       => 1,
            'status'         => 'active',
            'is_featured'    => 0,
            'expires_at'     => date('Y-m-d H:i:s', strtotime('+30 days')),
        ];

        return (int) model(JobModel::class)->insert(array_merge($defaults, $overrides), true);
    }
}
