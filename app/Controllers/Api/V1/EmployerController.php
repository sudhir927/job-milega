<?php

namespace App\Controllers\Api\V1;

use App\Libraries\ApiException;
use App\Services\EmployerService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Employer REST API endpoints (JWT + role=employer).
 */
class EmployerController extends ApiController
{
    private EmployerService $employerService;

    public function __construct()
    {
        $this->employerService = new EmployerService();
    }

    /**
     * POST|PUT /api/v1/employer/company
     */
    public function upsertCompany(): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'name'     => 'required|string|max_length[150]',
            'industry' => 'permit_empty|string|max_length[100]',
            'size'     => 'permit_empty|string|max_length[50]',
            'address'  => 'permit_empty|string|max_length[1000]',
            'city_id'  => 'permit_empty|is_natural_no_zero',
            'website'  => 'permit_empty|valid_url_strict|max_length[200]',
            'about'    => 'permit_empty|string|max_length[2000]',
        ]);

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        try {
            $company = $this->employerService->upsertCompany((int) $this->authUser()->id, $data);

            return $this->success($company, 'Company profile saved.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * POST /api/v1/employer/jobs
     */
    public function createJob(): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'category_id'    => 'required|is_natural_no_zero',
            'city_id'        => 'required|is_natural_no_zero',
            'title'          => 'required|string|max_length[180]',
            'description'    => 'required|string|max_length[5000]',
            'salary_min'     => 'permit_empty|is_natural',
            'salary_max'     => 'permit_empty|is_natural',
            'salary_type'    => 'permit_empty|in_list[monthly,daily]',
            'job_type'       => 'permit_empty|in_list[full_time,part_time,wfh,shift]',
            'experience_min' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[60]',
            'education_req'  => 'permit_empty|string|max_length[100]',
            'gender_pref'    => 'permit_empty|in_list[any,male,female]',
            'openings'       => 'permit_empty|is_natural_no_zero',
            'locality'       => 'permit_empty|string|max_length[150]',
            'contact_phone'  => 'permit_empty|regex_match[/^[6-9]\d{9}$/]',
        ]);

        if ($errors === null && isset($data['salary_min'], $data['salary_max'])
            && $data['salary_min'] !== '' && $data['salary_max'] !== ''
            && (int) $data['salary_max'] < (int) $data['salary_min']
        ) {
            $errors = ['salary_max' => 'Maximum salary must be greater than or equal to minimum salary.'];
        }

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        try {
            $job = $this->employerService->createJob((int) $this->authUser()->id, $data);

            return $this->success($job, 'Job created successfully.', 201);
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * PUT /api/v1/employer/jobs/{id}
     */
    public function updateJob(int $jobId): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'category_id'    => 'permit_empty|is_natural_no_zero',
            'city_id'        => 'permit_empty|is_natural_no_zero',
            'title'          => 'permit_empty|string|max_length[180]',
            'description'    => 'permit_empty|string|max_length[5000]',
            'salary_min'     => 'permit_empty|is_natural',
            'salary_max'     => 'permit_empty|is_natural',
            'salary_type'    => 'permit_empty|in_list[monthly,daily]',
            'job_type'       => 'permit_empty|in_list[full_time,part_time,wfh,shift]',
            'experience_min' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[60]',
            'education_req'  => 'permit_empty|string|max_length[100]',
            'gender_pref'    => 'permit_empty|in_list[any,male,female]',
            'openings'       => 'permit_empty|is_natural_no_zero',
            'locality'       => 'permit_empty|string|max_length[150]',
            'contact_phone'  => 'permit_empty|regex_match[/^[6-9]\d{9}$/]',
        ]);

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        try {
            $job = $this->employerService->updateJob((int) $this->authUser()->id, $jobId, $data);

            return $this->success($job, 'Job updated successfully.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * PATCH /api/v1/employer/jobs/{id}/status
     */
    public function updateJobStatus(int $jobId): ResponseInterface
    {
        $data   = $this->requestData();
        $action = (string) ($data['action'] ?? $data['status'] ?? '');

        if (trim($action) === '') {
            return $this->error('Validation failed.', 422, ['errors' => ['action' => 'Status action is required (pause, close, reopen).']]);
        }

        try {
            $job = $this->employerService->changeJobStatus((int) $this->authUser()->id, $jobId, $action);

            return $this->success($job, 'Job status updated.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * GET /api/v1/employer/jobs
     */
    public function listJobs(): ResponseInterface
    {
        [$page, $perPage] = $this->paginationParams();

        $filters = [
            'status'      => $this->request->getGet('status'),
            'city_id'     => $this->request->getGet('city_id'),
            'category_id' => $this->request->getGet('category_id'),
            'q'           => $this->request->getGet('q'),
        ];

        $result = $this->employerService->listEmployerJobs((int) $this->authUser()->id, $filters, $page, $perPage);

        return $this->success($result, 'Employer jobs fetched.');
    }

    /**
     * GET /api/v1/employer/jobs/{id}/applicants
     */
    public function applicants(int $jobId): ResponseInterface
    {
        [$page, $perPage] = $this->paginationParams();

        $filters = [
            'status'     => $this->request->getGet('status'),
            'experience' => $this->request->getGet('experience'),
            'city'       => $this->request->getGet('city') ?? $this->request->getGet('city_id'),
        ];

        try {
            $result = $this->employerService->listJobApplicants((int) $this->authUser()->id, $jobId, $filters, $page, $perPage);

            return $this->success($result, 'Applicants fetched.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * PATCH /api/v1/employer/applications/{id}
     */
    public function updateApplication(int $applicationId): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'status' => 'required|in_list[viewed,shortlisted,rejected,hired]',
            'note'   => 'permit_empty|string|max_length[255]',
        ]);

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        try {
            $updated = $this->employerService->updateApplicationStatus(
                (int) $this->authUser()->id,
                $applicationId,
                (string) $data['status'],
                isset($data['note']) ? (string) $data['note'] : null
            );

            return $this->success($updated, 'Application status updated.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * POST /api/v1/employer/unlock-contact
     */
    public function unlockContact(): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'seeker_id' => 'required|is_natural_no_zero',
            'job_id'    => 'permit_empty|is_natural_no_zero',
        ]);

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        try {
            $jobId = isset($data['job_id']) && $data['job_id'] !== '' ? (int) $data['job_id'] : null;
            $res   = $this->employerService->unlockContact((int) $this->authUser()->id, (int) $data['seeker_id'], $jobId);

            return $this->success($res, 'Candidate contact unlocked.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * GET /api/v1/employer/dashboard
     */
    public function dashboard(): ResponseInterface
    {
        try {
            $data = $this->employerService->getDashboard((int) $this->authUser()->id);

            return $this->success($data, 'Employer dashboard fetched.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * GET /api/v1/employer/candidates/search
     */
    public function searchCandidates(): ResponseInterface
    {
        [$page, $perPage] = $this->paginationParams();

        $filters = [
            'category'   => $this->request->getGet('category') ?? $this->request->getGet('category_id'),
            'city'       => $this->request->getGet('city') ?? $this->request->getGet('city_id'),
            'experience' => $this->request->getGet('experience'),
            'salary'     => $this->request->getGet('salary'),
            'skills'     => $this->request->getGet('skills'),
            'q'          => $this->request->getGet('q'),
        ];

        $result = $this->employerService->searchCandidates((int) $this->authUser()->id, $filters, $page, $perPage);

        return $this->success($result, 'Candidates fetched.');
    }

    /**
     * GET /api/v1/employer/candidates/{id}/resume
     */
    public function downloadCandidateResume(int $seekerId): ResponseInterface
    {
        $employerId = (int) $this->authUser()->id;
        $db         = db_connect();

        // Allow only if employer unlocked this candidate OR candidate applied to one of employer's jobs
        $unlocked = $db->table('contact_unlocks')
            ->where('employer_id', $employerId)
            ->where('seeker_id', $seekerId)
            ->countAllResults();

        $applied = $db->table('job_applications ja')
            ->join('jobs j', 'j.id = ja.job_id', 'inner')
            ->where('j.employer_id', $employerId)
            ->where('ja.seeker_id', $seekerId)
            ->countAllResults();

        if ($unlocked === 0 && $applied === 0) {
            return $this->error('Unlock candidate contact first to view their resume.', 403);
        }

        $profile = model(\App\Models\SeekerProfileModel::class)
            ->where('user_id', $seekerId)
            ->first();

        $resumePath = (string) ($profile->resume_path ?? '');
        if ($resumePath === '') {
            return $this->error('Candidate has not uploaded a resume.', 404);
        }

        $fullPath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . ltrim($resumePath, '/\\');
        if (! is_file($fullPath)) {
            return $this->error('Resume file not found on server.', 404);
        }

        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($fullPath) . '"')
            ->setBody((string) file_get_contents($fullPath));
    }

    /**
     * GET /api/v1/company/logo/{filename}
     */
    public function serveLogo(string $filename): ResponseInterface
    {
        $fullPath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'companies' . DIRECTORY_SEPARATOR . 'logos' . DIRECTORY_SEPARATOR . basename($filename);
        if (! is_file($fullPath)) {
            return $this->error('Logo not found.', 404);
        }

        $mime = mime_content_type($fullPath) ?: 'image/png';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($fullPath) . '"')
            ->setBody((string) file_get_contents($fullPath));
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function paginationParams(): array
    {
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $perPage = max(1, min(100, $perPage));

        return [$page, $perPage];
    }
}
