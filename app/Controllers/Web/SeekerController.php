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
            'metaTitle'    => 'Seeker Dashboard - JobSathi',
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
            session()->set('web_user_name', trim((string) $payload['name']) ?: session()->get('web_user_email'));

            return redirect()->to('/seeker/dashboard')->with('success', 'Profile updated.');
        } catch (ApiException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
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
