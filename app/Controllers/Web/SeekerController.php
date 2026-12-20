<?php

namespace App\Controllers\Web;

use App\Libraries\ApiException;
use App\Models\SeekerProfileModel;
use App\Services\FileUploadService;
use App\Services\JobActionService;
use App\Services\SeekerProfileService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Job Seeker web dashboard reusing SeekerProfileService and JobActionService.
 */
class SeekerController extends WebBaseController
{
    public function dashboard(): string
    {
        $seekerId      = (int) $this->webUserId();
        $profile       = (new SeekerProfileService())->getProfile($seekerId);
        $actionService = new JobActionService();
        $applications  = $actionService->listApplications($seekerId, null, 1, 20);
        $savedJobs     = $actionService->listSavedJobs($seekerId, 1, 20);

        return view('web/seeker_dashboard', [
            'metaTitle'    => 'Seeker Dashboard - Job Milega',
            'profile'      => $profile,
            'applications' => $applications['items'],
            'savedJobs'    => $savedJobs['items'],
            'cities'       => $this->activeCities(),
        ]);
    }

    public function updateProfile(): RedirectResponse
    {
        $seekerId = (int) $this->webUserId();
        $skills   = trim((string) $this->request->getPost('skills'));

        $payload = [
            'name'             => $this->request->getPost('name'),
            'phone'            => $this->request->getPost('phone'),
            'gender'           => $this->request->getPost('gender'),
            'city_id'          => $this->request->getPost('city_id'),
            'education'        => $this->request->getPost('education'),
            'experience_years' => $this->request->getPost('experience_years'),
            'expected_salary'  => $this->request->getPost('expected_salary'),
            'skills'           => $skills !== '' ? array_map('trim', explode(',', $skills)) : [],
            'about'            => $this->request->getPost('about'),
        ];

        try {
            (new SeekerProfileService())->updateProfile($seekerId, $payload);

            $empUpdates = [];
            foreach (['is_employed', 'current_company', 'current_title', 'employment_from', 'salary_currency', 'notice_period', 'industry', 'department', 'experience_history_json', 'education_history_json', 'certificates_json'] as $field) {
                $val = $this->request->getPost($field);
                if ($val !== null) {
                    $empUpdates[$field] = trim((string) $val);
                }
            }
            if ($empUpdates !== []) {
                model(\App\Models\SeekerProfileModel::class)
                    ->where('user_id', $seekerId)
                    ->set($empUpdates)
                    ->update();
            }

            session()->set('web_user_name', trim((string) $payload['name']) ?: session()->get('web_user_email'));

            return redirect()->to('/seeker/dashboard')->with('success', 'Profile updated.');
        } catch (ApiException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function aiGenerateResume()
    {
        $seekerId = (int) $this->webUserId();
        $profile  = (new SeekerProfileService())->getProfile($seekerId);
        $empRow   = model(\App\Models\SeekerProfileModel::class)
            ->where('user_id', $seekerId)
            ->first();

        $name       = trim((string) ($this->request->getPost('name') ?: ($profile['name'] ?? 'Candidate')));
        $title      = trim((string) ($this->request->getPost('current_title') ?: ($empRow->current_title ?? '')));
        $company    = trim((string) ($this->request->getPost('current_company') ?: ($empRow->current_company ?? '')));
        $industry   = trim((string) ($this->request->getPost('industry') ?: ($empRow->industry ?? '')));
        $department = trim((string) ($this->request->getPost('department') ?: ($empRow->department ?? '')));
        $education  = trim((string) ($this->request->getPost('education') ?: ($profile['education'] ?? '')));
        $expYears   = (float) ($this->request->getPost('experience_years') !== null ? $this->request->getPost('experience_years') : ($profile['experience_years'] ?? 0));
        $notice     = trim((string) ($this->request->getPost('notice_period') ?: ($empRow->notice_period ?? '')));
        $cityName   = trim((string) ($this->request->getPost('city_name') ?: ($profile['city_name'] ?? '')));
        $skillsRaw  = trim((string) ($this->request->getPost('skills') ?? ''));
        $skillsArr  = $skillsRaw !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $skillsRaw))))
            : array_values(array_filter(array_map('trim', (array) ($profile['skills'] ?? []))));
        $languages  = array_values(array_filter(array_map('trim', (array) ($profile['languages'] ?? []))));

        $roleLabel = $title !== '' ? $title : ($department !== '' ? $department . ' Professional' : 'Motivated Professional');
        $expLabel  = $expYears > 0 ? rtrim(rtrim(number_format($expYears, 1), '0'), '.') . ' years' : 'fresher';
        $topSkills = array_slice($skillsArr, 0, 5);
        $skillText = $topSkills !== [] ? implode(', ', $topSkills) : 'problem solving, communication, and teamwork';

        // Built-in smart ATS resume generator fallback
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
                . " Focused on delivering measurable impact, quality execution, and continuous growth."
            : "Detail-oriented and enthusiastic {$roleLabel}"
                . ($education !== '' ? " with {$education} qualification" : '')
                . " eager to launch a strong career"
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

        // Suggest complementary skills by industry/role
        $suggestedSkills = ['Communication', 'Problem Solving', 'Time Management', 'Teamwork'];
        $lowerContext    = strtolower($title . ' ' . $industry . ' ' . $department . ' ' . $skillsRaw);
        if (str_contains($lowerContext, 'php') || str_contains($lowerContext, 'software') || str_contains($lowerContext, 'it') || str_contains($lowerContext, 'developer')) {
            $suggestedSkills = ['Git', 'REST APIs', 'SQL', 'Debugging', 'Agile', 'HTML/CSS', 'JavaScript'];
        } elseif (str_contains($lowerContext, 'sales') || str_contains($lowerContext, 'marketing') || str_contains($lowerContext, 'tele')) {
            $suggestedSkills = ['CRM', 'Lead Generation', 'Client Relations', 'Negotiation', 'MS Excel', 'Follow-up'];
        } elseif (str_contains($lowerContext, 'hr') || str_contains($lowerContext, 'recruit')) {
            $suggestedSkills = ['Talent Acquisition', 'Screening', 'Onboarding', 'Interview Coordination', 'MS Excel'];
        }
        $mergedSkills = array_values(array_unique(array_merge($skillsArr, array_slice($suggestedSkills, 0, 4))));

        // Optional real AI call if GEMINI_API_KEY or OPENAI_API_KEY is configured
        $source    = 'Smart AI Engine (Job Milega)';
        $geminiKey = env('GEMINI_API_KEY');
        if (is_string($geminiKey) && trim($geminiKey) !== '') {
            try {
                $prompt = "Create an ATS-friendly Indian job resume JSON with keys: headline (string), summary (2-3 sentences string), bullets (array of 4 crisp action-verb achievement strings). Candidate data: Name={$name}, Title={$roleLabel}, Company={$company}, Experience={$expLabel}, Industry={$industry}, Department={$department}, Education={$education}, Skills=" . implode(', ', $skillsArr) . ", City={$cityName}, Notice={$notice}. Return ONLY valid JSON.";
                $client = \Config\Services::curlrequest(['timeout' => 12]);
                $res    = $client->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode($geminiKey), [
                    'headers' => ['Content-Type' => 'application/json'],
                    'json'    => [
                        'contents' => [['parts' => [['text' => $prompt]]]],
                    ],
                ]);
                if ($res->getStatusCode() >= 200 && $res->getStatusCode() < 300) {
                    $json = json_decode((string) $res->getBody(), true);
                    $text = (string) ($json['candidates'][0]['content']['parts'][0]['text'] ?? '');
                    $text = trim(preg_replace('/^```json\s*|\s*```$/i', '', trim($text)));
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
                log_message('warning', 'AI resume generation fallback used: {msg}', ['msg' => $e->getMessage()]);
            }
        }

        return $this->response->setJSON([
            'status'      => true,
            'source'      => $source,
            'headline'    => $headline,
            'summary'     => $summary,
            'bullets'     => $bullets,
            'skills'      => $mergedSkills,
            'languages'   => $languages !== [] ? $languages : ['English', 'Hindi'],
            'csrf_token'  => csrf_token(),
            'csrf_hash'   => csrf_hash(),
        ]);
    }

    public function resumeWizard(): string
    {
        $profile = (new SeekerProfileService())->getProfile((int) $this->webUserId());
        $empRow  = model(\App\Models\SeekerProfileModel::class)
            ->where('user_id', (int) $this->webUserId())
            ->first();

        return view('web/seeker_resume_wizard', [
            'metaTitle' => 'Guided AI Resume Builder - Job Milega',
            'profile'   => $profile,
            'empRow'    => $empRow,
            'cities'    => $this->activeCities(),
        ]);
    }

    public function resumeBuilder(): string
    {
        $profile = (new SeekerProfileService())->getProfile((int) $this->webUserId());
        $empRow  = model(\App\Models\SeekerProfileModel::class)
            ->where('user_id', (int) $this->webUserId())
            ->first();

        return view('web/seeker_resume_builder', [
            'metaTitle' => 'Resume Builder - Job Milega',
            'profile'   => $profile,
            'empRow'    => $empRow,
            'cities'    => $this->activeCities(),
        ]);
    }

    public function profileWizard(): string
    {
        $profile = (new SeekerProfileService())->getProfile((int) $this->webUserId());

        return view('web/seeker_profile_wizard', [
            'metaTitle' => 'Complete Your Profile - Job Milega',
            'profile'   => $profile,
            'cities'    => $this->activeCities(),
        ]);
    }

    public function activatePro()
    {
        $planName = trim((string) ($this->request->getPost('plan_name') ?? 'Pro Starter'));
        $plan     = model(\App\Models\PlanModel::class)
            ->where('name', $planName)
            ->where('for_role', 'job_seeker')
            ->first();

        if (! $plan) {
            return $this->response->setStatusCode(404)->setJSON(['status' => false, 'message' => 'Plan not found']);
        }

        $days = (int) ($plan->duration_days ?? 30);
        model(\App\Models\SubscriptionModel::class)->insert([
            'user_id'           => (int) $this->webUserId(),
            'plan_id'           => (int) $plan->id,
            'start_date'        => date('Y-m-d'),
            'end_date'          => date('Y-m-d', strtotime("+{$days} days")),
            'jobs_used'         => 0,
            'unlocks_used'      => 0,
            'status'            => 'active',
        ]);

        return $this->response->setJSON(['status' => true]);
    }

    public function uploadPhoto(): RedirectResponse
    {
        $file = $this->request->getFile('photo');
        if ($file === null || ! $file->isValid()) {
            return redirect()->to('/seeker/dashboard')->with('error', 'Choose a valid image file (JPG, PNG, or WEBP).');
        }

        $ext = strtolower($file->getExtension());
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || $file->getSizeByUnit('mb') > 2) {
            return redirect()->to('/seeker/dashboard')->with('error', 'Photo must be JPG, PNG, or WEBP under 2 MB.');
        }

        $targetDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'seekers' . DIRECTORY_SEPARATOR . 'photos';
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        model(\App\Models\SeekerProfileModel::class)
            ->where('user_id', (int) $this->webUserId())
            ->set(['photo' => 'seeker/photo/' . $newName])
            ->update();

        return redirect()->to('/seeker/dashboard')->with('success', 'Profile photo updated.');
    }

    public function servePhoto(string $filename)
    {
        $fullPath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'seekers' . DIRECTORY_SEPARATOR . 'photos' . DIRECTORY_SEPARATOR . basename($filename);
        if (! is_file($fullPath)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($fullPath, null)->inline();
    }

    public function uploadResume(): RedirectResponse
    {
        try {
            (new SeekerProfileService())->updateResume(
                (int) $this->webUserId(),
                $this->request->getFile('resume')
            );

            return redirect()->to('/seeker/dashboard')->with('success', 'Resume uploaded successfully.');
        } catch (ApiException $e) {
            return redirect()->to('/seeker/dashboard')->with('error', $e->getMessage());
        }
    }

    public function downloadResume(): ResponseInterface
    {
        $profile  = model(SeekerProfileModel::class)->find((int) $this->webUserId());
        $fullPath = (new FileUploadService())->resolveProtectedPath($profile?->resume_path);

        if ($fullPath === null) {
            return redirect()->to('/seeker/dashboard')->with('error', 'Upload a resume before downloading it.');
        }

        $mime = mime_content_type($fullPath) ?: 'application/octet-stream';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'attachment; filename="' . basename($fullPath) . '"')
            ->setBody((string) file_get_contents($fullPath));
    }
}
