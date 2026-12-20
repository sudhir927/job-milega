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

    /**
     * POST /api/v1/seeker/resume-builder/ai-generate
     */
    public function aiGenerateResume(): ResponseInterface
    {
        $user     = $this->authUser();
        $seekerId = (int) $user->id;
        $data     = $this->requestData();
        $profile  = $this->profileService->getProfile($seekerId);
        $empRow   = model(SeekerProfileModel::class)
            ->where('user_id', $seekerId)
            ->first();

        $name       = trim((string) (($data['name'] ?? '') ?: ($profile['name'] ?? 'Candidate')));
        $title      = trim((string) (($data['current_title'] ?? '') ?: ($empRow->current_title ?? '')));
        $company    = trim((string) (($data['current_company'] ?? '') ?: ($empRow->current_company ?? '')));
        $industry   = trim((string) (($data['industry'] ?? '') ?: ($empRow->industry ?? '')));
        $department = trim((string) (($data['department'] ?? '') ?: ($empRow->department ?? '')));
        $education  = trim((string) (($data['education'] ?? '') ?: ($profile['education'] ?? '')));
        $expYears   = (float) (array_key_exists('experience_years', $data) && $data['experience_years'] !== '' ? $data['experience_years'] : ($profile['experience_years'] ?? 0));
        $notice     = trim((string) (($data['notice_period'] ?? '') ?: ($empRow->notice_period ?? '')));
        $cityName   = trim((string) (($data['city_name'] ?? '') ?: ($profile['city']['name'] ?? '')));

        $skillsInput = $data['skills'] ?? '';
        if (is_array($skillsInput)) {
            $skillsArr = array_values(array_filter(array_map('trim', $skillsInput)));
        } elseif (is_string($skillsInput) && trim($skillsInput) !== '') {
            $skillsArr = array_values(array_filter(array_map('trim', explode(',', $skillsInput))));
        } else {
            $skillsArr = array_values(array_filter(array_map('trim', (array) ($profile['skills'] ?? []))));
        }

        $languages = array_values(array_filter(array_map('trim', (array) ($profile['languages'] ?? []))));
        $roleLabel = $title !== '' ? $title : ($department !== '' ? $department . ' Professional' : 'Motivated Professional');
        $expLabel  = $expYears > 0 ? rtrim(rtrim(number_format($expYears, 1), '0'), '.') . ' years' : 'fresher';
        $topSkills = array_slice($skillsArr, 0, 5);
        $skillText = $topSkills !== [] ? implode(', ', $topSkills) : 'problem solving, communication, and teamwork';

        $headline = $expYears > 0
            ? "{$roleLabel} | {$expLabel} Experience" . ($topSkills !== [] ? ' | ' . implode(' • ', array_slice($topSkills, 0, 3)) : '')
            : "{$roleLabel} | Fresher" . ($education !== '' ? " | {$education}" : '') . ($topSkills !== [] ? ' | ' . implode(' • ', array_slice($topSkills, 0, 3)) : '');

        $summary = $expYears > 0
            ? "Results-driven {$roleLabel} with {$expLabel} of hands-on experience"
                . ($company !== '' ? " at {$company}" : '')
                . ($industry !== '' ? " in the {$industry} sector" : '')
                . ". Proven expertise in {$skillText}. "
                . ($education !== '' ? "Holds {$education} qualification. " : '')
                . ($cityName !== '' ? "Based in {$cityName}" : 'Open to opportunities')
                . ($notice !== '' ? " with a notice period of {$notice}." : '.')
                . ' Focused on delivering measurable impact, quality execution, and continuous growth.'
            : "Detail-oriented and enthusiastic {$roleLabel}"
                . ($education !== '' ? " with {$education} qualification" : '')
                . ' eager to launch a strong career'
                . ($industry !== '' ? " in {$industry}" : '')
                . ". Skilled in {$skillText}. Quick learner with strong analytical and communication abilities, ready to contribute from day one.";

        $bullets = [];
        if ($title !== '' || $company !== '') {
            $bullets[] = 'Owned end-to-end responsibilities as ' . ($title !== '' ? $title : 'a key team member') . ($company !== '' ? " at {$company}" : '') . ', consistently meeting quality and delivery targets.';
        }
        if ($topSkills !== []) {
            $bullets[] = 'Applied core strengths in ' . implode(', ', array_slice($topSkills, 0, 4)) . ' to streamline workflows and improve team productivity.';
        }
        $bullets[] = 'Collaborated effectively with cross-functional teams and stakeholders to resolve issues quickly and support business goals.';
        if ($expYears >= 2) {
            $bullets[] = 'Mentored junior team members, documented best practices, and contributed to continuous process improvements.';
        }

        $suggestedSkills = ['Communication', 'Problem Solving', 'Time Management', 'Teamwork'];
        $lowerContext    = strtolower($title . ' ' . $industry . ' ' . $department . ' ' . implode(' ', $skillsArr));
        if (str_contains($lowerContext, 'php') || str_contains($lowerContext, 'software') || str_contains($lowerContext, 'it') || str_contains($lowerContext, 'developer') || str_contains($lowerContext, 'flutter')) {
            $suggestedSkills = ['Git', 'REST APIs', 'SQL', 'Debugging', 'Agile', 'HTML/CSS', 'JavaScript'];
        } elseif (str_contains($lowerContext, 'sales') || str_contains($lowerContext, 'marketing') || str_contains($lowerContext, 'tele')) {
            $suggestedSkills = ['CRM', 'Lead Generation', 'Client Relations', 'Negotiation', 'MS Excel', 'Follow-up'];
        } elseif (str_contains($lowerContext, 'hr') || str_contains($lowerContext, 'recruit')) {
            $suggestedSkills = ['Talent Acquisition', 'Screening', 'Onboarding', 'Interview Coordination', 'MS Excel'];
        }
        $mergedSkills = array_values(array_unique(array_merge($skillsArr, array_slice($suggestedSkills, 0, 4))));

        $source    = 'Smart AI Engine (Job Milega)';
        $geminiKey = env('GEMINI_API_KEY');
        if (is_string($geminiKey) && trim($geminiKey) !== '') {
            try {
                $prompt = "Create an ATS-friendly Indian job resume JSON with keys: headline (string), summary (2-3 sentences string), bullets (array of 4 crisp action-verb achievement strings). Candidate data: Name={$name}, Title={$roleLabel}, Company={$company}, Experience={$expLabel}, Industry={$industry}, Department={$department}, Education={$education}, Skills=" . implode(', ', $skillsArr) . ", City={$cityName}, Notice={$notice}. Return ONLY valid JSON.";
                $client = \Config\Services::curlrequest(['timeout' => 12]);
                $res    = $client->post(
                    'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode($geminiKey),
                    [
                        'headers' => ['Content-Type' => 'application/json'],
                        'json'    => [
                            'contents' => [['parts' => [['text' => $prompt]]]],
                        ],
                    ]
                );
                if ($res->getStatusCode() >= 200 && $res->getStatusCode() < 300) {
                    $json = json_decode((string) $res->getBody(), true);
                    $text = (string) ($json['candidates'][0]['content']['parts'][0]['text'] ?? '');
                    $text = trim((string) preg_replace('/^```json\s*|\s*```$/i', '', trim($text)));
                    $ai   = json_decode($text, true);
                    if (is_array($ai) && ! empty($ai['summary'])) {
                        $headline = (string) ($ai['headline'] ?? $headline);
                        $summary  = (string) $ai['summary'];
                        if (! empty($ai['bullets']) && is_array($ai['bullets'])) {
                            $bullets = array_values(array_map('strval', $ai['bullets']));
                        }
                        $source = 'Gemini AI';
                    }
                }
            } catch (\Throwable $e) {
                log_message('warning', 'API AI resume generation fallback used: {msg}', ['msg' => $e->getMessage()]);
            }
        }

        return $this->success([
            'source'    => $source,
            'headline'  => $headline,
            'summary'   => $summary,
            'bullets'   => $bullets,
            'skills'    => $mergedSkills,
            'languages' => $languages !== [] ? $languages : ['English', 'Hindi'],
        ], 'Resume content generated.');
    }

    /**
     * POST /api/v1/seeker/pro/activate
     */
    public function activatePro(): ResponseInterface
    {
        $data     = $this->requestData();
        $planName = trim((string) ($data['plan_name'] ?? 'Pro Starter'));
        $planId   = isset($data['plan_id']) ? (int) $data['plan_id'] : 0;

        $planModel = model(\App\Models\PlanModel::class);
        $plan = $planId > 0
            ? $planModel->where('id', $planId)->where('for_role', 'job_seeker')->first()
            : $planModel->where('name', $planName)->where('for_role', 'job_seeker')->first();

        if (! $plan) {
            return $this->error('Pro plan not found.', 404);
        }

        $days = (int) ($plan['duration_days'] ?? $plan->duration_days ?? 30);
        $id   = is_array($plan) ? (int) $plan['id'] : (int) $plan->id;
        $name = is_array($plan) ? (string) $plan['name'] : (string) $plan->name;

        $subId = model(\App\Models\SubscriptionModel::class)->insert([
            'user_id'      => (int) $this->authUser()->id,
            'plan_id'      => $id,
            'start_date'   => date('Y-m-d'),
            'end_date'     => date('Y-m-d', strtotime("+{$days} days")),
            'jobs_used'    => 0,
            'unlocks_used' => 0,
            'status'       => 'active',
        ], true);

        return $this->success([
            'subscription_id' => (int) $subId,
            'plan_id'         => $id,
            'plan_name'       => $name,
            'end_date'        => date('Y-m-d', strtotime("+{$days} days")),
        ], 'Pro plan activated.');
    }

    /**
     * GET /api/v1/seeker/photo/{filename}
     */
    public function servePhoto(string $filename): ResponseInterface
    {
        $fullPath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'seekers' . DIRECTORY_SEPARATOR . 'photos' . DIRECTORY_SEPARATOR . basename($filename);
        if (! is_file($fullPath)) {
            return $this->error(Bilingual::msg('file_not_found'), 404);
        }

        $mime = mime_content_type($fullPath) ?: 'image/jpeg';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . basename($fullPath) . '"')
            ->setBody((string) file_get_contents($fullPath));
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
