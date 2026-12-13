<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\CategoryModel;
use App\Models\CityModel;
use App\Models\CompanyModel;
use App\Models\JobModel;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class PublicWebsiteTest extends CIUnitTestCase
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
        service('cache')->clean();
        service('throttler')->remove('otp_ip_' . md5('0.0.0.0'));
        service('authContext')->clear();
    }

    public function testPublicPagesSeoLandingPagesJsonLdAndSitemapXml(): void
    {
        $userModel = model(UserModel::class);
        $empId     = (int) $userModel->insert([
            'role'   => 'employer',
            'email'  => 'web.emp@example.com',
            'status' => 'active',
        ], true);
        $companyId = (int) model(CompanyModel::class)->insert([
            'user_id'     => $empId,
            'name'        => 'Lucknow Express',
            'is_verified' => 1,
        ], true);

        $lucknow = model(CityModel::class)->where('name', 'Lucknow')->first();
        $driver  = model(CategoryModel::class)->where('name', 'Driver')->first();

        $jobId = (int) model(JobModel::class)->insert([
            'company_id'  => $companyId,
            'employer_id' => $empId,
            'category_id' => (int) $driver['id'],
            'city_id'     => (int) $lucknow['id'],
            'title'       => 'Delivery Van Driver',
            'slug'        => 'delivery-van-driver-lko1',
            'description' => 'Drive commercial van across Lucknow.',
            'salary_min'  => 16000,
            'salary_max'  => 20000,
            'status'      => 'active',
            'is_featured' => 1,
            'expires_at'  => date('Y-m-d H:i:s', strtotime('+30 days')),
        ], true);

        foreach (['/', '/jobs', '/companies', '/pricing', '/about', '/contact', '/privacy', '/terms', '/login'] as $page) {
            $this->get($page)->assertStatus(200);
        }

        $employerLogin = $this->get('login?role=employer');
        $employerLogin->assertStatus(200);
        $this->assertStringContainsString('value="employer" checked', $employerLogin->response()->getBody());

        $companyDirectory = $this->get('/companies');
        $companyDirectory->assertStatus(200);
        $companyDirectory->assertSee('Lucknow Express');

        $companyProfile = $this->get('/companies/' . $companyId);
        $companyProfile->assertStatus(200);
        $companyProfile->assertSee('Lucknow Express');

        $companyApi = $this->get('/api/v1/companies');
        $companyApi->assertStatus(200);
        $this->assertStringContainsString('Lucknow Express', $companyApi->response()->getBody());

        // SEO city & category landing pages
        $lkoResp = $this->get('jobs-in-lucknow');
        $lkoResp->assertStatus(200);
        $lkoResp->assertSee('Jobs in Lucknow');
        $lkoResp->assertSee('Delivery Van Driver');

        $drvResp = $this->get('driver-jobs');
        $drvResp->assertStatus(200);
        $drvResp->assertSee('Driver Jobs');
        $drvResp->assertSee('Delivery Van Driver');

        // Job detail has schema.org JobPosting JSON-LD
        $detailResp = $this->get('jobs/delivery-van-driver-lko1');
        $detailResp->assertStatus(200);
        $this->assertStringContainsString('"@type": "JobPosting"', $detailResp->response()->getBody());
        $detailResp->assertSee('Login to Apply');

        // Guest apply redirects to /login
        $this->post("jobs/{$jobId}/apply", [csrf_token() => csrf_hash()])
            ->assertRedirectTo('/login');

        // Sitemap.xml lists SEO routes & active job slug
        $sitemap = $this->get('sitemap.xml');
        $sitemap->assertStatus(200);
        $this->assertStringContainsString('application/xml', $sitemap->response()->getHeaderLine('Content-Type'));
        $body = $sitemap->response()->getBody();
        $this->assertStringContainsString('/jobs-in-lucknow', $body);
        $this->assertStringContainsString('/driver-jobs', $body);
        $this->assertStringContainsString('/jobs/delivery-van-driver-lko1', $body);
    }

    public function testWebOtpLoginSeekerApplyAndEmployerPostJob(): void
    {
        $lucknow = model(CityModel::class)->where('name', 'Lucknow')->first();
        $driver  = model(CategoryModel::class)->where('name', 'Driver')->first();

        // 1. Employer Email OTP login on web
        $this->post('login/send-otp', [
            csrf_token() => csrf_hash(),
            'email'      => 'web.hiring@example.com',
            'role'       => 'employer',
        ])->assertRedirectTo('/login');

        $this->post('login/verify-otp', [
            csrf_token() => csrf_hash(),
            'email'      => 'web.hiring@example.com',
            'otp'        => '123456',
            'role'       => 'employer',
        ])->assertRedirectTo('/employer/dashboard');

        $empSession = [
            'web_user_id'    => session()->get('web_user_id'),
            'web_user_role'  => 'employer',
            'web_user_email' => 'web.hiring@example.com',
            'web_user_name'  => 'web.hiring@example.com',
        ];

        $pricing = $this->withSession($empSession)->get('pricing');
        $pricing->assertStatus(200);
        $pricing->assertSee('checkout.razorpay.com/v1/checkout.js');
        $pricing->assertSee('Continue to payment');

        $invalidOrder = $this->withSession($empSession)->post('employer/payments/create-order', [
            csrf_token() => csrf_hash(),
            'plan_id'    => 'invalid',
        ]);
        $invalidOrder->assertStatus(422);
        $invalidOrder->assertJSONFragment([
            'status'  => false,
            'message' => 'Select a valid hiring plan.',
        ]);

        $this->withSession($empSession)->get('employer/dashboard')->assertStatus(200);
        $candidateSearch = $this->withSession($empSession)->get('employer/candidates');
        $candidateSearch->assertStatus(200);
        $candidateSearch->assertSee('Search Candidates');

        $this->withSession($empSession)->post('employer/company', [
            csrf_token() => csrf_hash(),
            'name'       => 'Web Builders Ltd',
            'city_id'    => (int) $lucknow['id'],
        ])->assertRedirectTo('/employer/dashboard');

        $companyDashboard = $this->withSession($empSession)->get('employer/dashboard');
        $companyDashboard->assertStatus(200);
        $this->assertStringContainsString(
            'Company profile saved. It will appear in the public directory after admin verification.',
            $companyDashboard->response()->getBody()
        );

        $this->withSession($empSession)->post('employer/jobs', [
            csrf_token()  => csrf_hash(),
            'title'       => 'Office Driver',
            'category_id' => (int) $driver['id'],
            'city_id'     => (int) $lucknow['id'],
            'description' => 'Company car driver.',
        ])->assertRedirectTo('/employer/dashboard');

        $posted = model(JobModel::class)->where('title', 'Office Driver')->first();
        $this->assertNotNull($posted);

        // Make job active and test seeker web dashboard + apply
        model(JobModel::class)->update($posted->id, ['status' => 'active']);

        $this->post('login/send-otp', [
            csrf_token() => csrf_hash(),
            'email'      => 'web.seeker@example.com',
            'role'       => 'job_seeker',
        ])->assertRedirectTo('/login');

        $this->post('login/verify-otp', [
            csrf_token() => csrf_hash(),
            'email'      => 'web.seeker@example.com',
            'otp'        => '123456',
            'role'       => 'job_seeker',
        ])->assertRedirectTo('/seeker/dashboard');

        $seekerSession = [
            'web_user_id'    => session()->get('web_user_id'),
            'web_user_role'  => 'job_seeker',
            'web_user_email' => 'web.seeker@example.com',
            'web_user_name'  => 'web.seeker@example.com',
        ];

        $this->withSession($seekerSession)
            ->post("jobs/{$posted->id}/apply", [csrf_token() => csrf_hash()])
            ->assertRedirect();

        $dash = $this->withSession($seekerSession)->get('seeker/dashboard');
        $dash->assertStatus(200);
        $dash->assertSee('Office Driver');
        $dash->assertSee('Upload Resume');

        $applicants = $this->withSession($empSession)->get("employer/jobs/{$posted->id}/applicants");
        $applicants->assertStatus(200);
        $applicants->assertSee('Application status');

        $application = db_connect()->table('job_applications')
            ->where('job_id', $posted->id)
            ->where('seeker_id', $seekerSession['web_user_id'])
            ->get()
            ->getRowArray();
        $this->assertIsArray($application);

        $this->withSession($empSession)->post('employer/applications/' . $application['id'], [
            csrf_token() => csrf_hash(),
            'status'     => 'shortlisted',
            'note'       => 'Please schedule an interview.',
        ])->assertRedirect();
        $this->assertSame('shortlisted', db_connect()->table('job_applications')->where('id', $application['id'])->get()->getRowArray()['status']);
    }
}
