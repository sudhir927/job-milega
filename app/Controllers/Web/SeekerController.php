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
            foreach (['is_employed', 'current_company', 'current_title', 'employment_from', 'salary_currency', 'notice_period', 'industry', 'department'] as $field) {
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
