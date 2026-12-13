<?php

namespace App\Services;

use App\Entities\JobEntity;
use App\Libraries\ApiException;
use App\Models\JobApplicationModel;
use App\Models\JobModel;
use App\Models\ReportModel;
use App\Models\SavedJobModel;
use App\Models\UserModel;
use Config\Database;

/**
 * Handles job applications, saved jobs, application tracking, and job reports.
 */
class JobActionService
{
    private JobModel $jobModel;
    private JobApplicationModel $applicationModel;
    private SavedJobModel $savedJobModel;
    private ReportModel $reportModel;
    private NotificationService $notificationService;

    public function __construct(
        ?JobModel $jobModel = null,
        ?JobApplicationModel $applicationModel = null,
        ?SavedJobModel $savedJobModel = null,
        ?ReportModel $reportModel = null,
        ?NotificationService $notificationService = null
    ) {
        $this->jobModel            = $jobModel ?? model(JobModel::class);
        $this->applicationModel    = $applicationModel ?? model(JobApplicationModel::class);
        $this->savedJobModel       = $savedJobModel ?? model(SavedJobModel::class);
        $this->reportModel         = $reportModel ?? model(ReportModel::class);
        $this->notificationService = $notificationService ?? new NotificationService();
    }

    /**
     * Apply to an active job (prevents duplicates and notifies the employer).
     *
     * @return array<string, mixed>
     */
    public function apply(int $jobId, int $seekerId): array
    {
        $job = $this->requireActiveJob($jobId);

        $existing = $this->applicationModel
            ->where('job_id', $jobId)
            ->where('seeker_id', $seekerId)
            ->first();

        if (is_array($existing)) {
            throw new ApiException('You have already applied for this job.', 409);
        }

        $now = date('Y-m-d H:i:s');
        $db  = Database::connect();
        $db->transBegin();

        try {
            $applicationId = (int) $this->applicationModel->insert([
                'job_id'     => $jobId,
                'seeker_id'  => $seekerId,
                'status'     => 'applied',
                'applied_at' => $now,
            ], true);

            $db->table('jobs')
                ->set('applies_count', 'applies_count + 1', false)
                ->where('id', $jobId)
                ->update();

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new ApiException('Unable to submit application.', 500);
            }

            $db->transCommit();
        } catch (ApiException $e) {
            $db->transRollback();
            throw $e;
        }

        $seeker     = model(UserModel::class)->find($seekerId);
        $seekerName = ($seeker !== null && ! empty($seeker->name)) ? $seeker->name : 'A candidate';

        $this->notificationService->send(
            (int) $job->employer_id,
            'New Job Application',
            "{$seekerName} applied for {$job->title}.",
            'new_application',
            [
                'job_id'         => $jobId,
                'application_id' => $applicationId,
                'seeker_id'      => $seekerId,
            ]
        );

        return [
            'application_id' => $applicationId,
            'job_id'         => $jobId,
            'status'         => 'applied',
            'applied_at'     => $now,
        ];
    }

    /**
     * Save a job for the seeker (idempotent).
     *
     * @return array<string, mixed>
     */
    public function saveJob(int $jobId, int $seekerId): array
    {
        $this->requireActiveJob($jobId);

        $existing = $this->savedJobModel
            ->where('seeker_id', $seekerId)
            ->where('job_id', $jobId)
            ->first();

        if ($existing === null) {
            $this->savedJobModel->insert([
                'seeker_id' => $seekerId,
                'job_id'    => $jobId,
            ]);
        }

        return [
            'job_id'   => $jobId,
            'is_saved' => true,
        ];
    }

    /**
     * Remove a job from the seeker's saved jobs.
     *
     * @return array<string, mixed>
     */
    public function unsaveJob(int $jobId, int $seekerId): array
    {
        $this->savedJobModel
            ->where('seeker_id', $seekerId)
            ->where('job_id', $jobId)
            ->delete();

        return [
            'job_id'   => $jobId,
            'is_saved' => false,
        ];
    }

    /**
     * List saved jobs for the authenticated seeker (single JOIN query, no N+1).
     *
     * @return array<string, mixed>
     */
    public function listSavedJobs(int $seekerId, int $page, int $perPage): array
    {
        $db      = Database::connect();
        $escaped = $db->escape($seekerId);

        $builder = $db->table('saved_jobs sj')
            ->select('j.id, j.title, j.slug, j.salary_min, j.salary_max, j.salary_type, j.job_type, j.locality, j.status, j.is_featured, sj.created_at AS saved_at, c.name AS company_name, c.logo AS company_logo, cat.name AS category_name, city.name AS city_name, ja.id AS applied_id')
            ->join('jobs j', 'j.id = sj.job_id')
            ->join('companies c', 'c.id = j.company_id')
            ->join('categories cat', 'cat.id = j.category_id')
            ->join('cities city', 'city.id = j.city_id')
            ->join('job_applications ja', "ja.job_id = j.id AND ja.seeker_id = {$escaped}", 'left')
            ->where('sj.seeker_id', $seekerId);

        $total  = $builder->countAllResults(false);
        $offset = ($page - 1) * $perPage;

        $rows = $builder
            ->orderBy('sj.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = array_map(static function (array $row): array {
            return [
                'job_id'        => (int) $row['id'],
                'title'         => $row['title'],
                'slug'          => $row['slug'],
                'company_name'  => $row['company_name'],
                'company_logo'  => $row['company_logo'],
                'category_name' => $row['category_name'],
                'city_name'     => $row['city_name'],
                'locality'      => $row['locality'],
                'salary_min'    => $row['salary_min'] !== null ? (int) $row['salary_min'] : null,
                'salary_max'    => $row['salary_max'] !== null ? (int) $row['salary_max'] : null,
                'salary_type'   => $row['salary_type'],
                'job_type'      => $row['job_type'],
                'job_status'    => $row['status'],
                'is_applied'    => ! empty($row['applied_id']),
                'saved_at'      => $row['saved_at'],
            ];
        }, $rows);

        return [
            'items'      => $items,
            'pagination' => $this->paginationMeta($page, $perPage, $total),
        ];
    }

    /**
     * List the seeker's job applications with status tracking.
     *
     * @return array<string, mixed>
     */
    public function listApplications(int $seekerId, ?string $status, int $page, int $perPage): array
    {
        $db      = Database::connect();
        $builder = $db->table('job_applications ja')
            ->select('ja.id AS application_id, ja.job_id, ja.status, ja.note, ja.applied_at, ja.updated_at, j.title, j.slug, j.salary_min, j.salary_max, j.salary_type, j.job_type, j.locality, j.status AS job_status, c.name AS company_name, c.logo AS company_logo, cat.name AS category_name, city.name AS city_name')
            ->join('jobs j', 'j.id = ja.job_id')
            ->join('companies c', 'c.id = j.company_id')
            ->join('categories cat', 'cat.id = j.category_id')
            ->join('cities city', 'city.id = j.city_id')
            ->where('ja.seeker_id', $seekerId);

        if ($status !== null && trim($status) !== '') {
            $builder->where('ja.status', trim($status));
        }

        $total  = $builder->countAllResults(false);
        $offset = ($page - 1) * $perPage;

        $rows = $builder
            ->orderBy('ja.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = array_map(static function (array $row): array {
            return [
                'application_id' => (int) $row['application_id'],
                'job_id'         => (int) $row['job_id'],
                'status'         => $row['status'],
                'note'           => $row['note'],
                'applied_at'     => $row['applied_at'],
                'updated_at'     => $row['updated_at'],
                'title'          => $row['title'],
                'slug'           => $row['slug'],
                'company_name'   => $row['company_name'],
                'company_logo'   => $row['company_logo'],
                'category_name'  => $row['category_name'],
                'city_name'      => $row['city_name'],
                'locality'       => $row['locality'],
                'salary_min'     => $row['salary_min'] !== null ? (int) $row['salary_min'] : null,
                'salary_max'     => $row['salary_max'] !== null ? (int) $row['salary_max'] : null,
                'salary_type'    => $row['salary_type'],
                'job_type'       => $row['job_type'],
                'job_status'     => $row['job_status'],
            ];
        }, $rows);

        return [
            'items'      => $items,
            'pagination' => $this->paginationMeta($page, $perPage, $total),
        ];
    }

    /**
     * Report a job listing for abuse/fraud review.
     *
     * @return array<string, mixed>
     */
    public function reportJob(int $jobId, int $reporterId, string $reason): array
    {
        $job = $this->jobModel->find($jobId);
        if (! $job instanceof JobEntity) {
            throw new ApiException('Job not found.', 404);
        }

        $existing = $this->reportModel
            ->where('reporter_id', $reporterId)
            ->where('job_id', $jobId)
            ->where('status', 'open')
            ->first();

        if (is_array($existing)) {
            throw new ApiException('You have already reported this job.', 409);
        }

        $reportId = (int) $this->reportModel->insert([
            'reporter_id' => $reporterId,
            'job_id'      => $jobId,
            'reason'      => trim($reason),
            'status'      => 'open',
        ], true);

        return [
            'report_id' => $reportId,
            'job_id'    => $jobId,
            'status'    => 'open',
        ];
    }

    private function requireActiveJob(int $jobId): JobEntity
    {
        $job = $this->jobModel->find($jobId);
        if (! $job instanceof JobEntity || $job->status !== 'active') {
            throw new ApiException('Job not found or no longer active.', 404);
        }

        if ($job->expires_at !== null && strtotime((string) $job->expires_at) < time()) {
            throw new ApiException('This job listing has expired.', 404);
        }

        return $job;
    }

    /**
     * @return array<string, int>
     */
    private function paginationMeta(int $page, int $perPage, int $total): array
    {
        return [
            'page'        => $page,
            'per_page'    => $perPage,
            'total'       => $total,
            'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 0,
        ];
    }
}
