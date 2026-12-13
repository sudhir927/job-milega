<?php

namespace App\Services;

use App\Entities\CompanyEntity;
use App\Entities\JobEntity;
use App\Entities\UserEntity;
use App\Libraries\ApiException;
use App\Models\CategoryModel;
use App\Models\CityModel;
use App\Models\CompanyModel;
use App\Models\ContactUnlockModel;
use App\Models\JobApplicationModel;
use App\Models\JobModel;
use App\Models\SettingModel;
use App\Models\UserModel;
use Config\Database;

/**
 * Handles employer company setup, job management, applicants, contact unlocks, dashboard, and candidate search.
 */
class EmployerService
{
    private CompanyModel $companyModel;
    private JobModel $jobModel;
    private JobApplicationModel $applicationModel;
    private ContactUnlockModel $unlockModel;
    private CityModel $cityModel;
    private CategoryModel $categoryModel;
    private SettingModel $settingModel;
    private SubscriptionService $subscriptionService;

    public function __construct(
        ?CompanyModel $companyModel = null,
        ?JobModel $jobModel = null,
        ?JobApplicationModel $applicationModel = null,
        ?ContactUnlockModel $unlockModel = null,
        ?CityModel $cityModel = null,
        ?CategoryModel $categoryModel = null,
        ?SettingModel $settingModel = null,
        ?SubscriptionService $subscriptionService = null
    ) {
        $this->companyModel        = $companyModel ?? model(CompanyModel::class);
        $this->jobModel            = $jobModel ?? model(JobModel::class);
        $this->applicationModel    = $applicationModel ?? model(JobApplicationModel::class);
        $this->unlockModel         = $unlockModel ?? model(ContactUnlockModel::class);
        $this->cityModel           = $cityModel ?? model(CityModel::class);
        $this->categoryModel       = $categoryModel ?? model(CategoryModel::class);
        $this->settingModel        = $settingModel ?? model(SettingModel::class);
        $this->subscriptionService = $subscriptionService ?? new SubscriptionService();
    }

    /**
     * Create or update the employer's company profile.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function upsertCompany(int $employerId, array $input): array
    {
        $cityId = isset($input['city_id']) && $input['city_id'] !== '' ? (int) $input['city_id'] : null;
        if ($cityId !== null) {
            $city = $this->cityModel->where('id', $cityId)->where('is_active', 1)->first();
            if ($city === null) {
                throw new ApiException('Selected city does not exist or is inactive.', 422);
            }
        }

        $existing = $this->companyModel->findByUserId($employerId);

        $payload = [
            'user_id'  => $employerId,
            'name'     => trim((string) $input['name']),
            'industry' => $this->nullableTrim($input['industry'] ?? null),
            'size'     => $this->nullableTrim($input['size'] ?? null),
            'address'  => $this->nullableTrim($input['address'] ?? null),
            'city_id'  => $cityId,
            'website'  => $this->nullableTrim($input['website'] ?? null),
            'about'    => $this->nullableTrim($input['about'] ?? null),
        ];

        if (isset($input['logo']) && trim((string) $input['logo']) !== '') {
            $payload['logo'] = trim((string) $input['logo']);
        }

        if ($existing === null) {
            $payload['is_verified'] = 0;
            $companyId              = (int) $this->companyModel->insert($payload, true);
        } else {
            $companyId = (int) $existing->id;
            $this->companyModel->update($companyId, $payload);
        }

        return $this->formatCompany($this->companyModel->find($companyId));
    }

    /**
     * Post a new job while enforcing plan limits and auto-approve setting.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function createJob(int $employerId, array $input): array
    {
        $company = $this->companyModel->findByUserId($employerId);
        if (! $company instanceof CompanyEntity) {
            throw new ApiException('Please create your company profile before posting a job.', 422);
        }

        $categoryId = (int) $input['category_id'];
        if ($this->categoryModel->where('id', $categoryId)->where('is_active', 1)->first() === null) {
            throw new ApiException('Selected category does not exist or is inactive.', 422);
        }

        $cityId = (int) $input['city_id'];
        if ($this->cityModel->where('id', $cityId)->where('is_active', 1)->first() === null) {
            throw new ApiException('Selected city does not exist or is inactive.', 422);
        }

        $isFeatured  = ! empty($input['is_featured']);
        $autoApprove = $this->settingModel->getBool('auto_approve_jobs', false);
        $status      = $autoApprove ? 'active' : 'pending';
        $title       = trim((string) $input['title']);

        $db = Database::connect();
        $db->transBegin();

        try {
            $this->subscriptionService->consumeJobPostCredit($employerId, $isFeatured);

            $skills = $this->normalizeStringList($input['skills'] ?? []);
            $jobId  = (int) $this->jobModel->insert([
                'company_id'     => $company->id,
                'employer_id'    => $employerId,
                'category_id'    => $categoryId,
                'city_id'        => $cityId,
                'title'          => $title,
                'slug'           => $this->generateSlug($title),
                'description'    => trim((string) $input['description']),
                'salary_min'     => isset($input['salary_min']) && $input['salary_min'] !== '' ? (int) $input['salary_min'] : null,
                'salary_max'     => isset($input['salary_max']) && $input['salary_max'] !== '' ? (int) $input['salary_max'] : null,
                'salary_type'    => $input['salary_type'] ?? 'monthly',
                'job_type'       => $input['job_type'] ?? 'full_time',
                'experience_min' => isset($input['experience_min']) && $input['experience_min'] !== '' ? round((float) $input['experience_min'], 1) : 0.0,
                'education_req'  => $this->nullableTrim($input['education_req'] ?? null),
                'gender_pref'    => $input['gender_pref'] ?? 'any',
                'openings'       => isset($input['openings']) && (int) $input['openings'] > 0 ? (int) $input['openings'] : 1,
                'locality'       => $this->nullableTrim($input['locality'] ?? null),
                'skills'         => json_encode($skills, JSON_UNESCAPED_UNICODE),
                'contact_phone'  => $this->nullableTrim($input['contact_phone'] ?? null),
                'status'         => $status,
                'is_featured'    => $isFeatured ? 1 : 0,
                'expires_at'     => date('Y-m-d H:i:s', strtotime('+30 days')),
                'views_count'    => 0,
                'applies_count'  => 0,
            ], true);

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new ApiException('Failed to create job.', 500);
            }

            $db->transCommit();
        } catch (ApiException $e) {
            $db->transRollback();
            throw $e;
        }

        return $this->getEmployerJobDetail($employerId, $jobId);
    }

    /**
     * Update an existing job owned by the employer.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function updateJob(int $employerId, int $jobId, array $input): array
    {
        $job = $this->requireOwnedJob($employerId, $jobId);

        $updates = [];

        if (isset($input['category_id'])) {
            $categoryId = (int) $input['category_id'];
            if ($this->categoryModel->where('id', $categoryId)->where('is_active', 1)->first() === null) {
                throw new ApiException('Selected category does not exist or is inactive.', 422);
            }
            $updates['category_id'] = $categoryId;
        }

        if (isset($input['city_id'])) {
            $cityId = (int) $input['city_id'];
            if ($this->cityModel->where('id', $cityId)->where('is_active', 1)->first() === null) {
                throw new ApiException('Selected city does not exist or is inactive.', 422);
            }
            $updates['city_id'] = $cityId;
        }

        if (isset($input['title']) && trim((string) $input['title']) !== '') {
            $title            = trim((string) $input['title']);
            $updates['title'] = $title;
            $updates['slug']  = $this->generateSlug($title);
        }

        foreach (['description', 'salary_type', 'job_type', 'gender_pref'] as $field) {
            if (isset($input[$field]) && trim((string) $input[$field]) !== '') {
                $updates[$field] = trim((string) $input[$field]);
            }
        }

        foreach (['education_req', 'locality', 'contact_phone'] as $nullField) {
            if (array_key_exists($nullField, $input)) {
                $updates[$nullField] = $this->nullableTrim($input[$nullField]);
            }
        }

        foreach (['salary_min', 'salary_max', 'openings'] as $intField) {
            if (array_key_exists($intField, $input)) {
                $updates[$intField] = $input[$intField] !== '' && $input[$intField] !== null ? (int) $input[$intField] : null;
            }
        }

        if (array_key_exists('experience_min', $input)) {
            $updates['experience_min'] = $input['experience_min'] !== '' && $input['experience_min'] !== null
                ? round((float) $input['experience_min'], 1)
                : 0.0;
        }

        if (array_key_exists('skills', $input)) {
            $updates['skills'] = json_encode($this->normalizeStringList($input['skills']), JSON_UNESCAPED_UNICODE);
        }

        if ($job->status === 'rejected') {
            $autoApprove              = $this->settingModel->getBool('auto_approve_jobs', false);
            $updates['status']        = $autoApprove ? 'active' : 'pending';
            $updates['reject_reason'] = null;
        }

        if ($updates !== []) {
            $this->jobModel->update($jobId, $updates);
        }

        return $this->getEmployerJobDetail($employerId, $jobId);
    }

    /**
     * Pause, close, or reopen an employer's job safely.
     *
     * @return array<string, mixed>
     */
    public function changeJobStatus(int $employerId, int $jobId, string $action): array
    {
        $job    = $this->requireOwnedJob($employerId, $jobId);
        $action = strtolower(trim($action));

        $newStatus = match ($action) {
            'pause', 'paused' => match ($job->status) {
                'active' => 'paused',
                default  => throw new ApiException('Only active jobs can be paused.', 422),
            },
            'close', 'closed' => match ($job->status) {
                'active', 'paused', 'pending' => 'closed',
                default                       => throw new ApiException('Job cannot be closed from current status.', 422),
            },
            'reopen', 'active' => match ($job->status) {
                'paused' => 'active',
                'closed' => $this->settingModel->getBool('auto_approve_jobs', false) ? 'active' : 'pending',
                default  => throw new ApiException('Only paused or closed jobs can be reopened.', 422),
            },
            default => throw new ApiException('Invalid status action. Use pause, close, or reopen.', 422),
        };

        $this->jobModel->update($jobId, ['status' => $newStatus]);

        return $this->getEmployerJobDetail($employerId, $jobId);
    }

    /**
     * List employer's jobs with filters and pagination.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listEmployerJobs(int $employerId, array $filters, int $page, int $perPage): array
    {
        $db      = Database::connect();
        $builder = $db->table('jobs j')
            ->select('j.*, c.name AS company_name, cat.name AS category_name, city.name AS city_name')
            ->join('companies c', 'c.id = j.company_id')
            ->join('categories cat', 'cat.id = j.category_id')
            ->join('cities city', 'city.id = j.city_id')
            ->where('j.employer_id', $employerId);

        if (! empty($filters['status'])) {
            $builder->where('j.status', (string) $filters['status']);
        }
        if (! empty($filters['city_id'])) {
            $builder->where('j.city_id', (int) $filters['city_id']);
        }
        if (! empty($filters['category_id'])) {
            $builder->where('j.category_id', (int) $filters['category_id']);
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('j.title', $q)
                ->orLike('j.locality', $q)
                ->groupEnd();
        }

        $total  = $builder->countAllResults(false);
        $offset = ($page - 1) * $perPage;

        $rows = $builder
            ->orderBy('j.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = array_map(fn (array $row) => $this->formatJobRow($row), $rows);

        return [
            'items'      => $items,
            'pagination' => $this->paginationMeta($page, $perPage, $total),
        ];
    }

    /**
     * List applicants for an employer's job with filters and phone masking.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function listJobApplicants(int $employerId, int $jobId, array $filters, int $page, int $perPage): array
    {
        $this->requireOwnedJob($employerId, $jobId);

        $db      = Database::connect();
        $builder = $db->table('job_applications ja')
            ->select('ja.id AS application_id, ja.job_id, ja.seeker_id, ja.status AS application_status, ja.note, ja.applied_at, u.name, u.email, u.phone, sp.gender, sp.city_id, sp.education, sp.experience_years, sp.expected_salary, sp.skills, sp.languages, sp.resume_path, sp.photo, sp.about, c.name AS city_name, cu.id AS unlock_id')
            ->join('users u', 'u.id = ja.seeker_id')
            ->join('seeker_profiles sp', 'sp.user_id = ja.seeker_id', 'left')
            ->join('cities c', 'c.id = sp.city_id', 'left')
            ->join('contact_unlocks cu', 'cu.employer_id = ' . $db->escape($employerId) . ' AND cu.seeker_id = ja.seeker_id', 'left')
            ->where('ja.job_id', $jobId);

        if (! empty($filters['status'])) {
            $builder->where('ja.status', (string) $filters['status']);
        }
        if (isset($filters['experience']) && $filters['experience'] !== '') {
            $builder->where('sp.experience_years >=', (float) $filters['experience']);
        }
        if (! empty($filters['city'])) {
            $builder->where('sp.city_id', (int) $filters['city']);
        }

        $total  = $builder->countAllResults(false);
        $offset = ($page - 1) * $perPage;

        $rows = $builder
            ->orderBy('ja.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = array_map(function (array $row): array {
            $unlocked = ! empty($row['unlock_id']);

            return [
                'application_id'      => (int) $row['application_id'],
                'job_id'              => (int) $row['job_id'],
                'seeker_id'           => (int) $row['seeker_id'],
                'status'              => $row['application_status'],
                'note'                => $row['note'],
                'applied_at'          => $row['applied_at'],
                'name'                => $row['name'],
                'phone'               => $unlocked ? $row['phone'] : $this->maskPhone($row['phone']),
                'email'               => $unlocked ? $row['email'] : $this->maskEmail($row['email']),
                'is_contact_unlocked' => $unlocked,
                'gender'              => $row['gender'],
                'city_id'             => $row['city_id'] !== null ? (int) $row['city_id'] : null,
                'city_name'           => $row['city_name'],
                'education'           => $row['education'],
                'experience_years'    => (float) ($row['experience_years'] ?? 0),
                'expected_salary'     => $row['expected_salary'] !== null ? (int) $row['expected_salary'] : null,
                'skills'              => $this->decodeJsonArray($row['skills']),
                'languages'           => $this->decodeJsonArray($row['languages']),
                'has_resume'          => ! empty($row['resume_path']),
                'resume_path'         => $unlocked && ! empty($row['resume_path']) ? $row['resume_path'] : null,
                'about'               => $row['about'],
            ];
        }, $rows);

        return [
            'items'      => $items,
            'pagination' => $this->paginationMeta($page, $perPage, $total),
        ];
    }

    /**
     * Update an application's status (viewed, shortlisted, rejected, hired) and optional note.
     *
     * @return array<string, mixed>
     */
    public function updateApplicationStatus(int $employerId, int $applicationId, string $status, ?string $note = null): array
    {
        $db  = Database::connect();
        $row = $db->table('job_applications ja')
            ->select('ja.*, j.employer_id, j.title AS job_title')
            ->join('jobs j', 'j.id = ja.job_id')
            ->where('ja.id', $applicationId)
            ->get()
            ->getRowArray();

        if (! is_array($row)) {
            throw new ApiException('Application not found.', 404);
        }

        if ((int) $row['employer_id'] !== $employerId) {
            throw new ApiException('Forbidden: you do not own this job application.', 403);
        }

        $updates = ['status' => $status];
        if ($note !== null) {
            $updates['note'] = $this->nullableTrim($note);
        }

        $this->applicationModel->update($applicationId, $updates);

        $updated  = $this->applicationModel->find($applicationId);
        $jobTitle = (string) ($row['job_title'] ?? 'the job');

        (new NotificationService())->send(
            (int) $updated['seeker_id'],
            'Application ' . ucfirst($status),
            "Your application for {$jobTitle} is now {$status}.",
            'application_status',
            [
                'job_id'         => (int) $updated['job_id'],
                'application_id' => (int) $updated['id'],
                'status'         => $status,
            ]
        );

        return [
            'id'         => (int) $updated['id'],
            'job_id'     => (int) $updated['job_id'],
            'seeker_id'  => (int) $updated['seeker_id'],
            'status'     => $updated['status'],
            'note'       => $updated['note'],
            'applied_at' => $updated['applied_at'],
            'updated_at' => $updated['updated_at'],
        ];
    }

    /**
     * Unlock a job seeker's contact details using the employer's active plan quota.
     *
     * @return array<string, mixed>
     */
    public function unlockContact(int $employerId, int $seekerId, ?int $jobId = null): array
    {
        $seeker = model(UserModel::class)->find($seekerId);
        if (! $seeker instanceof UserEntity || ! $seeker->isJobSeeker()) {
            throw new ApiException('Job seeker not found.', 404);
        }

        if ($jobId !== null) {
            $this->requireOwnedJob($employerId, $jobId);
        }

        $existing = $this->unlockModel
            ->where('employer_id', $employerId)
            ->where('seeker_id', $seekerId)
            ->first();

        if (is_array($existing)) {
            $plan = $this->subscriptionService->getOrProvisionActiveSubscription($employerId, 'employer');

            return [
                'seeker_id'         => $seekerId,
                'name'              => $seeker->name,
                'phone'             => $seeker->phone,
                'email'             => $seeker->email,
                'already_unlocked'  => true,
                'unlocked_at'       => $existing['unlocked_at'],
                'unlocks_remaining' => $plan['unlocks_remaining'],
            ];
        }

        $db = Database::connect();
        $db->transBegin();

        try {
            $updatedPlan = $this->subscriptionService->consumeContactUnlockCredit($employerId);
            $now         = date('Y-m-d H:i:s');

            $this->unlockModel->insert([
                'employer_id' => $employerId,
                'seeker_id'   => $seekerId,
                'job_id'      => $jobId,
                'unlocked_at' => $now,
            ]);

            if ($db->transStatus() === false) {
                $db->transRollback();
                throw new ApiException('Unable to unlock contact.', 500);
            }

            $db->transCommit();
        } catch (ApiException $e) {
            $db->transRollback();
            throw $e;
        }

        return [
            'seeker_id'         => $seekerId,
            'name'              => $seeker->name,
            'phone'             => $seeker->phone,
            'email'             => $seeker->email,
            'already_unlocked'  => false,
            'unlocked_at'       => $now,
            'unlocks_remaining' => $updatedPlan['unlocks_remaining'],
        ];
    }

    /**
     * Employer dashboard metrics and remaining subscription quota.
     *
     * @return array<string, mixed>
     */
    public function getDashboard(int $employerId): array
    {
        $db = Database::connect();

        $jobAgg = $db->table('jobs')
            ->select("COUNT(*) AS total_jobs,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_jobs,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_jobs,
                SUM(CASE WHEN status = 'paused' THEN 1 ELSE 0 END) AS paused_jobs,
                SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS closed_jobs,
                COALESCE(SUM(views_count), 0) AS total_views")
            ->where('employer_id', $employerId)
            ->get()
            ->getRowArray() ?? [];

        $appAgg = $db->table('job_applications ja')
            ->select("COUNT(*) AS total_applicants,
                SUM(CASE WHEN ja.status = 'shortlisted' THEN 1 ELSE 0 END) AS shortlisted_applicants")
            ->join('jobs j', 'j.id = ja.job_id')
            ->where('j.employer_id', $employerId)
            ->get()
            ->getRowArray() ?? [];

        $company = $this->companyModel->findByUserId($employerId);
        $plan    = $this->subscriptionService->getOrProvisionActiveSubscription($employerId, 'employer');

        return [
            'active_jobs'            => (int) ($jobAgg['active_jobs'] ?? 0),
            'pending_jobs'           => (int) ($jobAgg['pending_jobs'] ?? 0),
            'paused_jobs'            => (int) ($jobAgg['paused_jobs'] ?? 0),
            'closed_jobs'            => (int) ($jobAgg['closed_jobs'] ?? 0),
            'total_jobs'             => (int) ($jobAgg['total_jobs'] ?? 0),
            'total_views'            => (int) ($jobAgg['total_views'] ?? 0),
            'total_applicants'       => (int) ($appAgg['total_applicants'] ?? 0),
            'shortlisted_applicants' => (int) ($appAgg['shortlisted_applicants'] ?? 0),
            'company'                => $company !== null ? $this->formatCompany($company) : null,
            'plan_remaining'         => $plan,
        ];
    }

    /**
     * Search job seekers with category, city, experience, salary, and skills filters.
     * Masks candidate contact info unless unlocked by this employer.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function searchCandidates(int $employerId, array $filters, int $page, int $perPage): array
    {
        $db      = Database::connect();
        $builder = $db->table('users u')
            ->select('u.id AS seeker_id, u.name, u.phone, u.email, sp.gender, sp.city_id, sp.education, sp.experience_years, sp.expected_salary, sp.skills, sp.languages, sp.about, sp.profile_complete_percent, c.name AS city_name, cu.id AS unlock_id')
            ->join('seeker_profiles sp', 'sp.user_id = u.id')
            ->join('cities c', 'c.id = sp.city_id', 'left')
            ->join('contact_unlocks cu', 'cu.employer_id = ' . $db->escape($employerId) . ' AND cu.seeker_id = u.id', 'left')
            ->where('u.role', 'job_seeker')
            ->where('u.status', 'active');

        $cityId = (int) ($filters['city'] ?? $filters['city_id'] ?? 0);
        if ($cityId > 0) {
            $builder->where('sp.city_id', $cityId);
        }

        if (isset($filters['experience']) && $filters['experience'] !== '') {
            $builder->where('sp.experience_years >=', (float) $filters['experience']);
        }

        if (isset($filters['salary']) && $filters['salary'] !== '') {
            $builder->where('sp.expected_salary <=', (int) $filters['salary']);
        }

        $categoryParam = $filters['category'] ?? $filters['category_id'] ?? null;
        if ($categoryParam !== null && trim((string) $categoryParam) !== '') {
            $catKeyword = trim((string) $categoryParam);
            if (ctype_digit($catKeyword)) {
                $catRow     = $this->categoryModel->find((int) $catKeyword);
                $catKeyword = is_array($catRow) ? (string) $catRow['name'] : '';
            }
            if ($catKeyword !== '') {
                $builder->groupStart()
                    ->like('sp.skills', $catKeyword)
                    ->orLike('sp.about', $catKeyword)
                    ->orLike('sp.education', $catKeyword)
                    ->groupEnd();
            }
        }

        if (! empty($filters['skills'])) {
            $skillList = $this->normalizeStringList($filters['skills']);
            if ($skillList !== []) {
                $builder->groupStart();
                foreach ($skillList as $idx => $skill) {
                    if ($idx === 0) {
                        $builder->like('sp.skills', $skill);
                    } else {
                        $builder->orLike('sp.skills', $skill);
                    }
                }
                $builder->groupEnd();
            }
        }

        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('u.name', $q)
                ->orLike('sp.skills', $q)
                ->orLike('sp.about', $q)
                ->orLike('sp.education', $q)
                ->groupEnd();
        }

        $total  = $builder->countAllResults(false);
        $offset = ($page - 1) * $perPage;

        $rows = $builder
            ->orderBy('sp.profile_complete_percent', 'DESC')
            ->orderBy('u.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $items = array_map(function (array $row): array {
            $unlocked = ! empty($row['unlock_id']);

            return [
                'seeker_id'                => (int) $row['seeker_id'],
                'name'                     => $row['name'],
                'phone'                    => $unlocked ? $row['phone'] : $this->maskPhone($row['phone']),
                'email'                    => $unlocked ? $row['email'] : $this->maskEmail($row['email']),
                'is_contact_unlocked'      => $unlocked,
                'gender'                   => $row['gender'],
                'city_id'                  => $row['city_id'] !== null ? (int) $row['city_id'] : null,
                'city_name'                => $row['city_name'],
                'education'                => $row['education'],
                'experience_years'         => (float) ($row['experience_years'] ?? 0),
                'expected_salary'          => $row['expected_salary'] !== null ? (int) $row['expected_salary'] : null,
                'skills'                   => $this->decodeJsonArray($row['skills']),
                'languages'                => $this->decodeJsonArray($row['languages']),
                'has_resume'               => ! empty($row['resume_path']),
                'resume_path'              => $unlocked && ! empty($row['resume_path']) ? $row['resume_path'] : null,
                'about'                    => $row['about'],
                'profile_complete_percent' => (int) ($row['profile_complete_percent'] ?? 0),
            ];
        }, $rows);

        return [
            'items'      => $items,
            'pagination' => $this->paginationMeta($page, $perPage, $total),
        ];
    }

    private function requireOwnedJob(int $employerId, int $jobId): JobEntity
    {
        $job = $this->jobModel->find($jobId);
        if (! $job instanceof JobEntity) {
            throw new ApiException('Job not found.', 404);
        }

        if ((int) $job->employer_id !== $employerId) {
            throw new ApiException('Forbidden: you do not own this job.', 403);
        }

        return $job;
    }

    /**
     * @return array<string, mixed>
     */
    private function getEmployerJobDetail(int $employerId, int $jobId): array
    {
        $db  = Database::connect();
        $row = $db->table('jobs j')
            ->select('j.*, c.name AS company_name, cat.name AS category_name, city.name AS city_name')
            ->join('companies c', 'c.id = j.company_id')
            ->join('categories cat', 'cat.id = j.category_id')
            ->join('cities city', 'city.id = j.city_id')
            ->where('j.id', $jobId)
            ->where('j.employer_id', $employerId)
            ->get()
            ->getRowArray();

        if (! is_array($row)) {
            throw new ApiException('Job not found.', 404);
        }

        return $this->formatJobRow($row);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatJobRow(array $row): array
    {
        return [
            'id'             => (int) $row['id'],
            'company_id'     => (int) $row['company_id'],
            'company_name'   => $row['company_name'] ?? null,
            'employer_id'    => (int) $row['employer_id'],
            'category_id'    => (int) $row['category_id'],
            'category_name'  => $row['category_name'] ?? null,
            'city_id'        => (int) $row['city_id'],
            'city_name'      => $row['city_name'] ?? null,
            'title'          => $row['title'],
            'slug'           => $row['slug'],
            'description'    => $row['description'],
            'salary_min'     => $row['salary_min'] !== null ? (int) $row['salary_min'] : null,
            'salary_max'     => $row['salary_max'] !== null ? (int) $row['salary_max'] : null,
            'salary_type'    => $row['salary_type'],
            'job_type'       => $row['job_type'],
            'experience_min' => (float) $row['experience_min'],
            'education_req'  => $row['education_req'],
            'gender_pref'    => $row['gender_pref'],
            'openings'       => (int) $row['openings'],
            'locality'       => $row['locality'],
            'skills'         => $this->decodeJsonArray($row['skills'] ?? null),
            'contact_phone'  => $row['contact_phone'],
            'status'         => $row['status'],
            'reject_reason'  => $row['reject_reason'],
            'is_featured'    => (bool) $row['is_featured'],
            'expires_at'     => $row['expires_at'],
            'views_count'    => (int) $row['views_count'],
            'applies_count'  => (int) $row['applies_count'],
            'created_at'     => $row['created_at'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCompany(CompanyEntity $company): array
    {
        $city = $company->city_id !== null ? $this->cityModel->find($company->city_id) : null;

        return [
            'id'          => (int) $company->id,
            'user_id'     => (int) $company->user_id,
            'name'        => $company->name,
            'logo'        => $company->logo,
            'industry'    => $company->industry,
            'size'        => $company->size,
            'address'     => $company->address,
            'city_id'     => $company->city_id,
            'city_name'   => is_array($city) ? $city['name'] : null,
            'website'     => $company->website,
            'about'       => $company->about,
            'is_verified' => (bool) $company->is_verified,
        ];
    }

    private function generateSlug(string $title): string
    {
        helper('text');
        $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
        if ($base === '') {
            $base = 'job';
        }

        return substr($base, 0, 180) . '-' . bin2hex(random_bytes(3));
    }

    private function nullableTrim(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * @param mixed $raw
     * @return list<string>
     */
    private function normalizeStringList(mixed $raw): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw     = is_array($decoded) ? $decoded : explode(',', $raw);
        }

        if (! is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $item) {
            $val = trim((string) $item);
            if ($val !== '' && ! in_array($val, $out, true)) {
                $out[] = $val;
            }
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function decodeJsonArray(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    private function maskPhone(?string $phone): ?string
    {
        if ($phone === null || $phone === '') {
            return null;
        }
        $len = strlen($phone);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($phone, 0, 2) . str_repeat('*', $len - 4) . substr($phone, -2);
    }

    private function maskEmail(?string $email): ?string
    {
        if ($email === null || $email === '' || ! str_contains($email, '@')) {
            return null;
        }
        [$local, $domain] = explode('@', $email, 2);
        $prefix           = substr($local, 0, min(2, strlen($local)));

        return $prefix . '***@' . $domain;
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
