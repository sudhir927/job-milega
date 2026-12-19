<?php

namespace App\Controllers\Web;

use App\Libraries\ApiException;
use App\Services\EmployerService;
use App\Services\PaymentService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Employer web dashboard and Post Job form reusing EmployerService.
 */
class EmployerController extends WebBaseController
{
    public function dashboard(): string
    {
        $employerId = (int) $this->webUserId();
        $service    = new EmployerService();
        $dashboard  = $service->getDashboard($employerId);
        $jobs       = $service->listEmployerJobs($employerId, [], 1, 20);

        return view('web/employer_dashboard', [
            'metaTitle'  => 'Employer Dashboard - JobSathi',
            'dashboard'  => $dashboard,
            'jobs'       => $jobs['items'],
            'cities'     => $this->activeCities(),
            'categories' => $this->activeCategories(),
        ]);
    }

    public function saveCompany(): RedirectResponse
    {
        $employerId = (int) $this->webUserId();
        $name       = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Company name is required.');
        }

        try {
            (new EmployerService())->upsertCompany($employerId, [
                'name'     => $name,
                'industry' => $this->request->getPost('industry'),
                'size'     => $this->request->getPost('size'),
                'city_id'  => $this->request->getPost('city_id'),
                'address'  => $this->request->getPost('address'),
                'about'    => $this->request->getPost('about'),
            ]);

            return redirect()->to('/employer/dashboard')->with('success', 'Company profile saved.');
        } catch (ApiException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function createJob(): RedirectResponse
    {
        $employerId = (int) $this->webUserId();
        $skills     = trim((string) $this->request->getPost('skills'));

        try {
            $job = (new EmployerService())->createJob($employerId, [
                'title'          => $this->request->getPost('title'),
                'category_id'    => $this->request->getPost('category_id'),
                'city_id'        => $this->request->getPost('city_id'),
                'salary_min'     => $this->request->getPost('salary_min'),
                'salary_max'     => $this->request->getPost('salary_max'),
                'salary_type'    => $this->request->getPost('salary_type') ?? 'monthly',
                'job_type'       => $this->request->getPost('job_type') ?? 'full_time',
                'experience_min' => $this->request->getPost('experience_min') ?? 0,
                'openings'       => $this->request->getPost('openings') ?? 1,
                'locality'       => $this->request->getPost('locality'),
                'contact_phone'  => $this->request->getPost('contact_phone'),
                'skills'         => $skills !== '' ? array_map('trim', explode(',', $skills)) : [],
                'description'    => $this->request->getPost('description'),
            ]);

            $msg = $job['status'] === 'active'
                ? 'Job posted and published live!'
                : 'Job posted and submitted for admin approval.';

            return redirect()->to('/employer/dashboard')->with('success', $msg);
        } catch (ApiException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function applicants(int $jobId): string|RedirectResponse
    {
        $employerId = (int) $this->webUserId();
        $status     = (string) ($this->request->getGet('status') ?? '');
        $allowed    = ['', 'applied', 'viewed', 'shortlisted', 'rejected', 'hired'];
        if (! in_array($status, $allowed, true)) {
            return redirect()->to('/employer/dashboard')->with('error', 'Invalid applicant status filter.');
        }

        $experience = $this->request->getGet('experience');
        $city       = $this->request->getGet('city_id');
        if (($experience !== null && $experience !== '' && ! is_numeric($experience))
            || ($city !== null && $city !== '' && ! ctype_digit((string) $city))
        ) {
            return redirect()->to('/employer/dashboard')->with('error', 'Invalid applicant filter.');
        }

        try {
            $result = (new EmployerService())->listJobApplicants(
                $employerId,
                $jobId,
                [
                    'status'     => $status,
                    'experience' => $experience,
                    'city'       => $city,
                ],
                max(1, (int) ($this->request->getGet('page') ?? 1)),
                50
            );

            return view('web/employer_applicants', [
                'metaTitle' => 'Applicants - JobSathi',
                'jobId'     => $jobId,
                'filters'   => ['status' => $status, 'experience' => $experience, 'city_id' => $city],
                'applicants' => $result['items'],
                'cities'    => $this->activeCities(),
            ]);
        } catch (ApiException $e) {
            return redirect()->to('/employer/dashboard')->with('error', $e->getMessage());
        }
    }

    public function updateApplication(int $applicationId): RedirectResponse
    {
        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['viewed', 'shortlisted', 'rejected', 'hired'], true)) {
            return redirect()->back()->with('error', 'Choose a valid application status.');
        }

        try {
            (new EmployerService())->updateApplicationStatus(
                (int) $this->webUserId(),
                $applicationId,
                $status,
                (string) ($this->request->getPost('note') ?? '')
            );

            return redirect()->back()->with('success', 'Applicant status updated.');
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function changeJobStatus(int $jobId): RedirectResponse
    {
        $action = (string) $this->request->getPost('action');
        if (! in_array($action, ['pause', 'close', 'reopen'], true)) {
            return redirect()->back()->with('error', 'Choose a valid job action.');
        }

        try {
            (new EmployerService())->changeJobStatus((int) $this->webUserId(), $jobId, $action);

            return redirect()->to('/employer/dashboard')->with('success', 'Job status updated.');
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function searchCandidates(): string|RedirectResponse
    {
        $experience = $this->request->getGet('experience');
        $salary     = $this->request->getGet('salary_max');
        $city       = $this->request->getGet('city_id');
        $category   = $this->request->getGet('category_id');

        if (($experience !== null && $experience !== '' && (! is_numeric($experience) || (float) $experience < 0 || (float) $experience > 60))
            || ($salary !== null && $salary !== '' && (! ctype_digit((string) $salary) || (int) $salary > 10000000))
            || ($city !== null && $city !== '' && ! ctype_digit((string) $city))
            || ($category !== null && $category !== '' && ! ctype_digit((string) $category))
        ) {
            return redirect()->to('/employer/candidates')->with('error', 'One or more candidate search filters are invalid.');
        }

        $filters = [
            'category'   => $category,
            'city'       => $city,
            'experience' => $experience,
            'salary'     => $salary,
            'skills'     => $this->request->getGet('skills'),
            'q'          => $this->request->getGet('q'),
        ];

        $result = (new EmployerService())->searchCandidates(
            (int) $this->webUserId(),
            $filters,
            max(1, (int) ($this->request->getGet('page') ?? 1)),
            30
        );

        return view('web/employer_candidates', [
            'metaTitle'  => 'Search Candidates - JobSathi',
            'filters'    => $filters,
            'candidates' => $result['items'],
            'cities'     => $this->activeCities(),
            'categories' => $this->activeCategories(),
        ]);
    }

    public function unlockCandidate(int $seekerId): RedirectResponse
    {
        $jobId = $this->request->getPost('job_id');

        if ($jobId !== null && $jobId !== '' && ! ctype_digit((string) $jobId)) {
            return redirect()->back()->with('error', 'Invalid job reference.');
        }

        try {
            (new EmployerService())->unlockContact(
                (int) $this->webUserId(),
                $seekerId,
                $jobId !== null && $jobId !== '' ? (int) $jobId : null
            );

            return redirect()->back()->with('success', 'Candidate contact unlocked.');
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function downloadCandidateResume(int $seekerId)
    {
        $employerId = (int) $this->webUserId();
        $unlocked   = model(\App\Models\ContactUnlockModel::class)
            ->where('employer_id', $employerId)
            ->where('seeker_id', $seekerId)
            ->first();

        if (! $unlocked) {
            return redirect()->back()->with('error', 'Unlock candidate contact first to view their resume.');
        }

        $profile = model(\App\Models\SeekerProfileModel::class)
            ->where('user_id', $seekerId)
            ->first();

        $resumePath = (string) ($profile->resume_path ?? '');
        if ($resumePath === '') {
            return redirect()->back()->with('error', 'Candidate has not uploaded a resume.');
        }

        $fullPath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . ltrim($resumePath, '/\\');
        if (! is_file($fullPath)) {
            return redirect()->back()->with('error', 'Resume file not found on server.');
        }

        return $this->response->download($fullPath, null)->inline();
    }

    public function serveLogo(string $filename)
    {
        $fullPath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'companies' . DIRECTORY_SEPARATOR . 'logos' . DIRECTORY_SEPARATOR . basename($filename);
        if (! is_file($fullPath)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($fullPath, null)->inline();
    }

    public function createPaymentOrder(): ResponseInterface
    {
        $planId = $this->request->getPost('plan_id');
        if (! is_scalar($planId) || ! ctype_digit((string) $planId) || (int) $planId < 1) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => false,
                'message' => 'Select a valid hiring plan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        try {
            $order = (new PaymentService())->createOrder(
                (int) $this->webUserId(),
                (int) $planId
            );

            return $this->response->setJSON([
                'status' => true,
                'data' => $order,
                'csrf_hash' => csrf_hash(),
            ]);
        } catch (ApiException $e) {
            return $this->response->setStatusCode($e->getStatusCode())->setJSON([
                'status' => false,
                'message' => $e->getMessage(),
                'csrf_hash' => csrf_hash(),
            ]);
        } catch (\RuntimeException $e) {
            log_message('error', 'Employer payment order unavailable: {message}', ['message' => $e->getMessage()]);

            return $this->response->setStatusCode(503)->setJSON([
                'status' => false,
                'message' => 'Online payment is not configured. Please contact support.',
                'csrf_hash' => csrf_hash(),
            ]);
        }
    }

    public function verifyPayment(): ResponseInterface
    {
        $payload = [
            'razorpay_order_id' => $this->request->getPost('razorpay_order_id'),
            'razorpay_payment_id' => $this->request->getPost('razorpay_payment_id'),
            'razorpay_signature' => $this->request->getPost('razorpay_signature'),
        ];
        foreach ($payload as $value) {
            if (! is_string($value) || trim($value) === '') {
                return $this->response->setStatusCode(422)->setJSON([
                    'status' => false,
                    'message' => 'Payment verification data is incomplete.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }
        }

        try {
            $result = (new PaymentService())->verifyPayment(
                (int) $this->webUserId(),
                $payload
            );

            return $this->response->setJSON([
                'status' => true,
                'data' => $result,
                'csrf_hash' => csrf_hash(),
            ]);
        } catch (ApiException $e) {
            return $this->response->setStatusCode($e->getStatusCode())->setJSON([
                'status' => false,
                'message' => $e->getMessage(),
                'csrf_hash' => csrf_hash(),
            ]);
        }
    }
}
