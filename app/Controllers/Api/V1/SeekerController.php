<?php

namespace App\Controllers\Api\V1;

use App\Libraries\ApiException;
use App\Libraries\Bilingual;
use App\Models\SeekerProfileModel;
use App\Services\FileUploadService;
use App\Services\JobActionService;
use App\Services\SeekerProfileService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Job Seeker profile & media endpoints (JWT + role=job_seeker).
 */
class SeekerController extends ApiController
{
    private SeekerProfileService $profileService;
    private FileUploadService $fileService;

    public function __construct()
    {
        $this->profileService = new SeekerProfileService();
        $this->fileService    = new FileUploadService();
    }

    /**
     * GET /api/v1/seeker/profile
     */
    public function profile(): ResponseInterface
    {
        $user = $this->authUser();

        try {
            $profile = $this->profileService->getProfile((int) $user->id);

            return $this->success($profile, Bilingual::msg('profile_fetched'));
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * PUT /api/v1/seeker/profile
     */
    public function updateProfile(): ResponseInterface
    {
        $user = $this->authUser();
        $data = $this->requestData();

        $rules = [
            'name'             => 'permit_empty|string|max_length[120]',
            'phone'            => 'permit_empty|regex_match[/^[6-9]\d{9}$/]',
            'gender'           => 'permit_empty|in_list[male,female,other]',
            'dob'              => 'permit_empty|valid_date[Y-m-d]',
            'city_id'          => 'permit_empty|is_natural_no_zero',
            'education'        => 'permit_empty|string|max_length[100]',
            'experience_years' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[60]',
            'expected_salary'  => 'permit_empty|is_natural|less_than_equal_to[10000000]',
            'about'            => 'permit_empty|string|max_length[1000]',
        ];

        $messages = [
            'name' => [
                'max_length' => Bilingual::msg('name_max'),
            ],
            'phone' => [
                'regex_match' => Bilingual::msg('phone_invalid'),
            ],
            'gender' => [
                'in_list' => Bilingual::msg('gender_invalid'),
            ],
            'dob' => [
                'valid_date' => Bilingual::msg('dob_invalid'),
            ],
            'city_id' => [
                'is_natural_no_zero' => Bilingual::msg('city_invalid'),
            ],
            'education' => [
                'max_length' => Bilingual::msg('education_max'),
            ],
            'experience_years' => [
                'decimal'               => Bilingual::msg('experience_invalid'),
                'greater_than_equal_to' => Bilingual::msg('experience_invalid'),
                'less_than_equal_to'    => Bilingual::msg('experience_invalid'),
            ],
            'expected_salary' => [
                'is_natural'         => Bilingual::msg('salary_invalid'),
                'less_than_equal_to' => Bilingual::msg('salary_invalid'),
            ],
            'about' => [
                'max_length' => Bilingual::msg('about_max'),
            ],
        ];

        $errors = $this->validatePayload($data, $rules, $messages) ?? [];

        if (isset($data['skills'])) {
            $skills = is_string($data['skills']) ? json_decode($data['skills'], true) : $data['skills'];
            if (! is_array($skills) || count($skills) > 20) {
                $errors['skills'] = Bilingual::msg('skills_invalid');
            }
        }

        if (isset($data['languages'])) {
            $languages = is_string($data['languages']) ? json_decode($data['languages'], true) : $data['languages'];
            if (! is_array($languages) || count($languages) > 10) {
                $errors['languages'] = Bilingual::msg('languages_invalid');
            }
        }

        if ($errors !== []) {
            return $this->error(Bilingual::msg('validation_failed'), 422, ['errors' => $errors]);
        }

        try {
            $updated = $this->profileService->updateProfile((int) $user->id, $data);

            return $this->success($updated, Bilingual::msg('profile_updated'));
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * POST /api/v1/seeker/photo
     */
    public function uploadPhoto(): ResponseInterface
    {
        $user = $this->authUser();
        $file = $this->request->getFile('photo');

        try {
            $profile = $this->profileService->updatePhoto((int) $user->id, $file);

            return $this->success($profile, Bilingual::msg('photo_uploaded'));
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * GET /api/v1/seeker/photo
     */
    public function downloadPhoto(): ResponseInterface
    {
        return $this->serveProtectedProfileFile('photo');
    }

    /**
     * POST /api/v1/seeker/resume
     */
    public function uploadResume(): ResponseInterface
    {
        $user = $this->authUser();
        $file = $this->request->getFile('resume');

        try {
            $profile = $this->profileService->updateResume((int) $user->id, $file);

            return $this->success($profile, Bilingual::msg('resume_uploaded'));
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * GET /api/v1/seeker/resume
     */
    public function downloadResume(): ResponseInterface
    {
        return $this->serveProtectedProfileFile('resume_path');
    }

    /**
     * GET /api/v1/seeker/saved-jobs
     */
    public function savedJobs(): ResponseInterface
    {
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(100, (int) ($this->request->getGet('per_page') ?? 20)));

        $result = (new JobActionService())->listSavedJobs((int) $this->authUser()->id, $page, $perPage);

        return $this->success($result, 'Saved jobs fetched.');
    }

    /**
     * GET /api/v1/seeker/applications
     */
    public function applications(): ResponseInterface
    {
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = max(1, min(100, (int) ($this->request->getGet('per_page') ?? 20)));
        $status  = $this->request->getGet('status');

        $result = (new JobActionService())->listApplications(
            (int) $this->authUser()->id,
            $status !== null ? (string) $status : null,
            $page,
            $perPage
        );

        return $this->success($result, 'Applications fetched.');
    }

    private function serveProtectedProfileFile(string $column): ResponseInterface
    {
        $user    = $this->authUser();
        $profile = model(SeekerProfileModel::class)->find((int) $user->id);

        $relPath  = $profile !== null ? ($profile->{$column} ?? null) : null;
        $fullPath = $this->fileService->resolveProtectedPath($relPath);

        if ($fullPath === null) {
            return $this->error(Bilingual::msg('file_not_found'), 404);
        }

        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($fullPath) . '"')
            ->setBody((string) file_get_contents($fullPath));
    }
}
