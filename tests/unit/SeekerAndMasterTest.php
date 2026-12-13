<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Libraries\ApiException;
use App\Libraries\JwtService;
use App\Models\CityModel;
use App\Models\UserModel;
use App\Services\FileUploadService;
use App\Services\SeekerProfileService;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class SeekerAndMasterTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        service('authContext')->clear();
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->tempFiles = [];

        parent::tearDown();
    }

    public function testSeekerProfileGetUpdateBilingualValidationAndCompletion(): void
    {
        $token = $this->createTokenForRole('job_seeker', 'seeker.step4@example.com');
        $city  = model(CityModel::class)->first();

        // Initial GET creates profile at 0%
        $getResp = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->get('api/v1/seeker/profile');
        $getResp->assertStatus(200);
        $getJson = json_decode($getResp->getJSON(), true);
        $this->assertSame(0, $getJson['data']['profile_complete_percent']);

        // Invalid input returns bilingual English | Hindi error messages
        $badResp = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->withBodyFormat('json')
            ->put('api/v1/seeker/profile', [
                'phone'  => '12345',
                'gender' => 'unknown',
            ]);
        $badResp->assertStatus(422);
        $badJson = json_decode($badResp->getJSON(), true);
        $this->assertFalse($badJson['status']);
        $this->assertStringContainsString(' | ', $badJson['message']);
        $this->assertStringContainsString('10-digit', $badJson['data']['errors']['phone']);
        $this->assertStringContainsString('मोबाइल नंबर', $badJson['data']['errors']['phone']);

        // Accept-Language: hi returns Hindi-only validation message
        $hiResp = $this->withHeaders([
            'Authorization'   => 'Bearer ' . $token,
            'Accept-Language' => 'hi',
        ])->withBodyFormat('json')->put('api/v1/seeker/profile', [
            'phone' => '12345',
        ]);
        $hiResp->assertStatus(422);
        $hiJson = json_decode($hiResp->getJSON(), true);
        $this->assertStringNotContainsString('10-digit', $hiJson['data']['errors']['phone']);
        $this->assertStringContainsString('मोबाइल नंबर', $hiJson['data']['errors']['phone']);

        // Valid update populates 8/10 checkpoints => 80%
        $putResp = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->withBodyFormat('json')
            ->put('api/v1/seeker/profile', [
                'name'             => 'Ramesh Kumar',
                'phone'            => '9876543210',
                'gender'           => 'male',
                'dob'              => '1998-05-15',
                'city_id'          => (int) $city['id'],
                'education'        => '12th Pass',
                'experience_years' => '2.5',
                'expected_salary'  => 18000,
                'skills'           => ['Driving (LMV)', 'Parcel Delivery'],
                'languages'        => ['Hindi', 'English'],
                'about'            => 'Experienced delivery rider.',
            ]);

        $putResp->assertStatus(200);
        $putJson = json_decode($putResp->getJSON(), true);
        $this->assertTrue($putJson['status']);
        $this->assertSame('Ramesh Kumar', $putJson['data']['name']);
        $this->assertSame(80, $putJson['data']['profile_complete_percent']);
        $this->assertSame(['Driving (LMV)', 'Parcel Delivery'], $putJson['data']['skills']);
    }

    public function testEmployerRoleIsBlockedFromSeekerEndpoints(): void
    {
        $token = $this->createTokenForRole('employer', 'employer.step4@example.com');

        $resp = $this->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->get('api/v1/seeker/profile');

        $resp->assertStatus(403);
    }

    public function testSecureFileUploadServiceValidatesMimeAndStoresInProtectedDir(): void
    {
        $userId = (int) model(UserModel::class)->insert([
            'role'   => 'job_seeker',
            'email'  => 'upload.seeker@example.com',
            'status' => 'active',
        ], true);

        $profileService = new SeekerProfileService();
        $fileService    = new FileUploadService();

        // 1. Reject fake PNG (plain text with .png extension)
        $fakePngPath = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'fake_photo.png';
        file_put_contents($fakePngPath, '<?php echo "not an image"; ?>');
        $this->tempFiles[] = $fakePngPath;

        $fakeUpload = $this->createTestUploadedFile($fakePngPath, 'fake.png', 'image/png');
        try {
            $fileService->uploadImage($fakeUpload, 'seekers/photos');
            $this->fail('Expected ApiException for fake PNG');
        } catch (ApiException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }

        // 2. Valid PNG image succeeds & updates completion percent
        $realPngPath = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'real_photo.png';
        $img         = imagecreatetruecolor(16, 16);
        imagepng($img, $realPngPath);
        imagedestroy($img);
        $this->tempFiles[] = $realPngPath;

        $validPhoto = $this->createTestUploadedFile($realPngPath, 'avatar.png', 'image/png');
        $afterPhoto = $profileService->updatePhoto($userId, $validPhoto);
        $this->assertTrue($afterPhoto['has_photo']);
        $this->assertSame(10, $afterPhoto['profile_complete_percent']);

        $storedPhotoRow = model(\App\Models\SeekerProfileModel::class)->find($userId);
        $resolvedPhoto  = $fileService->resolveProtectedPath($storedPhotoRow->photo);
        $this->assertNotNull($resolvedPhoto);
        $this->tempFiles[] = $resolvedPhoto;
        $this->assertNotSame('avatar.png', basename($resolvedPhoto));

        // 3. Valid PDF resume succeeds & increases completion percent to 20%
        $realPdfPath = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'resume.pdf';
        file_put_contents($realPdfPath, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");
        $this->tempFiles[] = $realPdfPath;

        $validResume = $this->createTestUploadedFile($realPdfPath, 'my_cv.pdf', 'application/pdf');
        $afterResume = $profileService->updateResume($userId, $validResume);
        $this->assertTrue($afterResume['has_resume']);
        $this->assertSame(20, $afterResume['profile_complete_percent']);

        $storedResumeRow = model(\App\Models\SeekerProfileModel::class)->find($userId);
        $resolvedResume  = $fileService->resolveProtectedPath($storedResumeRow->resume_path);
        $this->assertNotNull($resolvedResume);
        $this->tempFiles[] = $resolvedResume;
    }

    public function testMasterEndpointsSearchAndPaginate(): void
    {
        $citiesResp = $this->get('api/v1/master/cities?q=Luck&page=1&per_page=5');
        $citiesResp->assertStatus(200);
        $citiesJson = json_decode($citiesResp->getJSON(), true);
        $this->assertTrue($citiesJson['status']);
        $this->assertCount(1, $citiesJson['data']['items']);
        $this->assertSame('Lucknow', $citiesJson['data']['items'][0]['name']);

        $catResp = $this->get('api/v1/master/categories?page=1&per_page=5');
        $catResp->assertStatus(200);
        $catJson = json_decode($catResp->getJSON(), true);
        $this->assertCount(5, $catJson['data']['items']);
        $this->assertSame(20, $catJson['data']['pagination']['total']);

        $skillResp = $this->get('api/v1/master/skills?q=Driving&page=1&per_page=10');
        $skillResp->assertStatus(200);
        $skillJson = json_decode($skillResp->getJSON(), true);
        $this->assertGreaterThanOrEqual(2, count($skillJson['data']['items']));
    }

    private function createTokenForRole(string $role, string $email): string
    {
        $userModel = model(UserModel::class);
        $userId    = (int) $userModel->insert([
            'role'   => $role,
            'email'  => $email,
            'status' => 'active',
        ], true);

        $user = $userModel->find($userId);

        return (new JwtService())->issueAccessToken($user);
    }

    private function createTestUploadedFile(string $path, string $originalName, string $mime): UploadedFile
    {
        return new class ($path, $originalName, $mime, filesize($path), UPLOAD_ERR_OK) extends UploadedFile {
            public function isValid(): bool
            {
                return is_file($this->getTempName());
            }

            public function move(string $targetPath, ?string $name = null, bool $overwrite = false): bool
            {
                $targetPath = rtrim($targetPath, '\\/') . DIRECTORY_SEPARATOR;
                $dest       = $targetPath . ($name ?? basename($this->getTempName()));
                if (! copy($this->getTempName(), $dest)) {
                    return false;
                }
                $this->hasMoved = true;
                $this->path     = $dest;

                return true;
            }
        };
    }
}
