<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\AdminLogModel;
use App\Models\CategoryModel;
use App\Models\CityModel;
use App\Models\CompanyModel;
use App\Models\JobModel;
use App\Models\NotificationModel;
use App\Models\PaymentModel;
use App\Models\PlanModel;
use App\Models\SeekerProfileModel;
use App\Models\SettingModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class AdminPanelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    private array $adminSession = [];

    protected function setUp(): void
    {
        parent::setUp();
        $admin = model(UserModel::class)->where('role', 'admin')->first();
        $this->adminSession = [
            'admin_user_id' => (int) $admin->id,
            'admin_name'    => $admin->name,
            'admin_email'   => $admin->email,
        ];
    }

    public function testUnauthenticatedAdminRoutesRedirectToLogin(): void
    {
        $this->get('admin')->assertRedirectTo('/admin/login');
        $this->get('admin/jobs')->assertRedirectTo('/admin/login');
    }

    public function testAllAdminPagesAndDatatablesRenderCleanly(): void
    {
        $pages = [
            'admin',
            'admin/seekers',
            'admin/employers',
            'admin/jobs',
            'admin/companies',
            'admin/categories',
            'admin/cities',
            'admin/skills',
            'admin/plans',
            'admin/payments',
            'admin/banners',
            'admin/reports',
            'admin/settings',
            'admin/broadcast',
            'admin/logs',
        ];

        foreach ($pages as $page) {
            $resp = $this->withSession($this->adminSession)->get($page);
            $resp->assertStatus(200);
        }

        $dtEndpoints = [
            'admin/users/datatable?role=job_seeker&draw=1&start=0&length=10',
            'admin/jobs/datatable?draw=1&start=0&length=10',
            'admin/companies/datatable?draw=1&start=0&length=10',
            'admin/payments/datatable?draw=1&start=0&length=10',
            'admin/logs/datatable?draw=1&start=0&length=10',
        ];

        foreach ($dtEndpoints as $endpoint) {
            $resp = $this->withSession($this->adminSession)->get($endpoint);
            $resp->assertStatus(200);
            $json = json_decode($resp->getJSON(), true);
            $this->assertArrayHasKey('recordsTotal', $json);
            $this->assertArrayHasKey('data', $json);
        }
    }

    public function testAdminJobModerationUserBlockCompanyVerifyCsvSettingsAndBroadcast(): void
    {
        $userModel = model(UserModel::class);
        $empId     = (int) $userModel->insert([
            'role'   => 'employer',
            'name'   => 'Emp One',
            'email'  => 'emp.admin@example.com',
            'status' => 'active',
        ], true);
        $seekerId  = (int) $userModel->insert([
            'role'   => 'job_seeker',
            'name'   => 'Seeker One',
            'email'  => 'seeker.admin@example.com',
            'status' => 'active',
        ], true);

        $city     = model(CityModel::class)->first();
        $category = model(CategoryModel::class)->first();

        model(SeekerProfileModel::class)->insert([
            'user_id' => $seekerId,
            'city_id' => (int) $city['id'],
        ]);

        $companyId = (int) model(CompanyModel::class)->insert([
            'user_id'     => $empId,
            'name'        => 'VerifyMe Logistics',
            'is_verified' => 0,
        ], true);

        $jobId = (int) model(JobModel::class)->insert([
            'company_id'  => $companyId,
            'employer_id' => $empId,
            'category_id' => (int) $category['id'],
            'city_id'     => (int) $city['id'],
            'title'       => 'Warehouse Loader',
            'slug'        => 'warehouse-loader-test',
            'description' => 'Loading and unloading.',
            'status'      => 'pending',
        ], true);

        // 1. Approve pending job
        $this->withSession($this->adminSession)
            ->post("admin/jobs/{$jobId}/approve", [csrf_token() => csrf_hash()])
            ->assertRedirect();
        $this->assertSame('active', model(JobModel::class)->find($jobId)->status);
        $this->assertNotNull(model(NotificationModel::class)->where('user_id', $empId)->where('type', 'job_approved')->first());

        // 2. Reject job with reason
        $this->withSession($this->adminSession)
            ->post("admin/jobs/{$jobId}/reject", [
                csrf_token()    => csrf_hash(),
                'reject_reason' => 'Duplicate listing',
            ])
            ->assertRedirect();
        $rejected = model(JobModel::class)->find($jobId);
        $this->assertSame('rejected', $rejected->status);
        $this->assertSame('Duplicate listing', $rejected->reject_reason);

        // 3. Verify company badge
        $this->withSession($this->adminSession)
            ->post("admin/companies/{$companyId}/verify", [csrf_token() => csrf_hash()])
            ->assertRedirect();
        $this->assertTrue(model(CompanyModel::class)->find($companyId)->is_verified);

        // 4. Block seeker
        $this->withSession($this->adminSession)
            ->post("admin/users/{$seekerId}/status", [
                csrf_token() => csrf_hash(),
                'status'     => 'blocked',
            ])
            ->assertRedirect();
        $this->assertSame('blocked', $userModel->find($seekerId)->status);

        // 5. Payments CSV export
        $basicPlan = model(PlanModel::class)->where('name', 'Basic')->first();
        model(PaymentModel::class)->insert([
            'user_id'           => $empId,
            'plan_id'           => (int) $basicPlan['id'],
            'razorpay_order_id' => 'order_csv_1',
            'amount'            => '499.00',
            'status'            => 'paid',
        ]);
        $csvResp = $this->withSession($this->adminSession)->get('admin/payments/export');
        $csvResp->assertStatus(200);
        $this->assertStringContainsString('text/csv', $csvResp->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('order_csv_1', $csvResp->response()->getBody());

        // 6. Settings save
        $this->withSession($this->adminSession)
            ->post('admin/settings', [
                csrf_token()         => csrf_hash(),
                'auto_approve_jobs'  => '1',
                'support_phone'      => '+918888888888',
                'app_min_version'    => '1.0.0',
                'app_latest_version' => '1.2.0',
            ])
            ->assertRedirect();
        $this->assertTrue(model(SettingModel::class)->getBool('auto_approve_jobs'));
        $this->assertSame('1.2.0', model(SettingModel::class)->getValue('app_latest_version'));

        // 7. Push broadcast to city
        $userModel->update($seekerId, ['status' => 'active']);
        $this->withSession($this->adminSession)
            ->post('admin/broadcast', [
                csrf_token() => csrf_hash(),
                'audience'   => 'city',
                'city_id'    => (int) $city['id'],
                'title'      => 'City Hiring Drive',
                'body'       => 'Walk-in interviews this weekend.',
            ])
            ->assertRedirect();
        $this->assertNotNull(model(NotificationModel::class)->where('user_id', $seekerId)->where('type', 'broadcast')->first());

        // 8. Admin activity logs recorded
        $this->assertGreaterThanOrEqual(5, model(AdminLogModel::class)->countAllResults());
    }
}
