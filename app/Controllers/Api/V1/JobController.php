<?php

namespace App\Controllers\Api\V1;

use App\Libraries\ApiException;
use App\Services\JobActionService;
use App\Services\JobSearchService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Public & Job Seeker job search, detail, apply, save, and report endpoints.
 */
class JobController extends ApiController
{
    private JobSearchService $searchService;
    private JobActionService $actionService;

    public function __construct()
    {
        $this->searchService = new JobSearchService();
        $this->actionService = new JobActionService();
    }

    /**
     * GET /api/v1/jobs
     */
    public function index(): ResponseInterface
    {
        [$page, $perPage] = $this->paginationParams();

        $filters = [
            'q'             => $this->request->getGet('q'),
            'company_id'   => $this->request->getGet('company_id'),
            'city_id'       => $this->request->getGet('city_id'),
            'category_id'   => $this->request->getGet('category_id'),
            'salary_min'    => $this->request->getGet('salary_min'),
            'job_type'      => $this->request->getGet('job_type'),
            'experience'    => $this->request->getGet('experience'),
            'posted_within' => $this->request->getGet('posted_within'),
            'sort'          => $this->request->getGet('sort'),
        ];

        $user     = $this->authUser();
        $seekerId = ($user !== null && $user->isJobSeeker()) ? (int) $user->id : null;

        $result = $this->searchService->searchJobs($filters, $seekerId, $page, $perPage);

        return $this->success($result, 'Jobs fetched successfully.');
    }

    /**
     * GET /api/v1/jobs/{id}
     */
    public function show(int $jobId): ResponseInterface
    {
        $user     = $this->authUser();
        $seekerId = ($user !== null && $user->isJobSeeker()) ? (int) $user->id : null;

        try {
            $job = $this->searchService->getJobDetail($jobId, $seekerId);

            return $this->success($job, 'Job details fetched.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * GET /api/v1/jobs/{id}/similar
     */
    public function similar(int $jobId): ResponseInterface
    {
        $user     = $this->authUser();
        $seekerId = ($user !== null && $user->isJobSeeker()) ? (int) $user->id : null;

        try {
            $items = $this->searchService->getSimilarJobs($jobId, $seekerId);

            return $this->success(['items' => $items], 'Similar jobs fetched.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * POST /api/v1/jobs/{id}/apply
     */
    public function apply(int $jobId): ResponseInterface
    {
        try {
            $result = $this->actionService->apply($jobId, (int) $this->authUser()->id);

            return $this->success($result, 'Application submitted successfully.', 201);
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * POST /api/v1/jobs/{id}/save
     */
    public function save(int $jobId): ResponseInterface
    {
        try {
            $result = $this->actionService->saveJob($jobId, (int) $this->authUser()->id);

            return $this->success($result, 'Job saved.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * DELETE /api/v1/jobs/{id}/save
     */
    public function unsave(int $jobId): ResponseInterface
    {
        $result = $this->actionService->unsaveJob($jobId, (int) $this->authUser()->id);

        return $this->success($result, 'Job removed from saved jobs.');
    }

    /**
     * POST /api/v1/jobs/{id}/report
     */
    public function report(int $jobId): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'reason' => 'required|string|min_length[5]|max_length[255]',
        ]);

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        try {
            $result = $this->actionService->reportJob($jobId, (int) $this->authUser()->id, (string) $data['reason']);

            return $this->success($result, 'Job reported for review.', 201);
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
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
