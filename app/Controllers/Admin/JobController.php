<?php

namespace App\Controllers\Admin;

use App\Libraries\ApiException;
use App\Models\CategoryModel;
use App\Models\CityModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Admin job moderation (approve/reject with reason), edit, feature toggle, and delete.
 */
class JobController extends AdminBaseController
{
    public function index(): string
    {
        return view('admin/jobs', [
            'pageTitle'     => 'Jobs Management',
            'statusFilter'  => (string) ($this->request->getGet('status') ?? ''),
            'categories'    => model(CategoryModel::class)->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
            'cities'        => model(CityModel::class)->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function datatable(): ResponseInterface
    {
        $dt     = $this->dataTableParams();
        $status = trim((string) ($this->request->getGet('status') ?? ''));

        return $this->json($this->adminService->dataTableJobs(
            $dt['draw'],
            $dt['start'],
            $dt['length'],
            $dt['search'],
            $status
        ));
    }

    public function approve(int $jobId): RedirectResponse
    {
        try {
            $this->adminService->approveJob($this->adminId(), $jobId);

            return redirect()->back()->with('success', 'Job approved and published.');
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function reject(int $jobId): RedirectResponse
    {
        $reason = trim((string) $this->request->getPost('reject_reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'Rejection reason is required.');
        }

        try {
            $this->adminService->rejectJob($this->adminId(), $jobId, $reason);

            return redirect()->back()->with('success', 'Job rejected and employer notified.');
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function update(int $jobId): RedirectResponse
    {
        $input = [
            'title'       => (string) $this->request->getPost('title'),
            'category_id' => (string) $this->request->getPost('category_id'),
            'city_id'     => (string) $this->request->getPost('city_id'),
            'salary_min'  => (string) $this->request->getPost('salary_min'),
            'salary_max'  => (string) $this->request->getPost('salary_max'),
            'description' => (string) $this->request->getPost('description'),
        ];

        if (trim($input['title']) === '' || trim($input['description']) === '') {
            return redirect()->back()->with('error', 'Title and description are required.');
        }

        try {
            $this->adminService->updateJob($this->adminId(), $jobId, $input);

            return redirect()->back()->with('success', 'Job updated successfully.');
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function toggleFeature(int $jobId): RedirectResponse
    {
        try {
            $featured = $this->adminService->toggleFeatureJob($this->adminId(), $jobId);

            return redirect()->back()->with('success', $featured ? 'Job marked as featured.' : 'Job removed from featured.');
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function delete(int $jobId): RedirectResponse
    {
        try {
            $this->adminService->deleteJob($this->adminId(), $jobId);

            return redirect()->back()->with('success', 'Job deleted.');
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
